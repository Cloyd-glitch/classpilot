<?php

namespace App\Http\Controllers\Students;

use App\Enums\StudentImportStatus;
use App\Http\Controllers\Controller;
use App\Jobs\CommitStudentImportJob;
use App\Jobs\ParseStudentImportPreviewJob;
use App\Models\StudentImport;
use App\Models\StudentImportRow;
use App\Models\User;
use App\Services\Students\StudentImportCsvValidator;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentImportController extends Controller
{
    public function index(Request $request, TenantContext $tenantContext): Response
    {
        Gate::authorize('viewAny', StudentImport::class);

        /** @var User $user */
        $user = $request->user();

        $importId = $request->integer('import');
        $activeImport = $importId > 0
            ? StudentImport::query()->findOrFail($importId)
            : StudentImport::query()->latest()->first();

        if ($activeImport !== null) {
            Gate::authorize('view', $activeImport);
        }

        $rowFilter = $request->string('filter')->toString();
        $rowFilter = in_array($rowFilter, ['all', 'errors', 'valid'], true) ? $rowFilter : 'all';

        $previewRows = null;
        if ($activeImport !== null) {
            $rowsQuery = $activeImport->rows()->orderBy('row_number');

            if ($rowFilter === 'errors') {
                $rowsQuery->where('is_valid', false);
            } elseif ($rowFilter === 'valid') {
                $rowsQuery->where('is_valid', true);
            }

            $previewRows = $rowsQuery->paginate(20)->withQueryString();
        }

        $recentImports = StudentImport::query()
            ->with('uploadedBy')
            ->latest()
            ->limit(8)
            ->get();

        return Inertia::render('students/imports/Index', [
            'activeImport' => $activeImport === null ? null : [
                'id' => $activeImport->id,
                'originalFilename' => $activeImport->original_filename,
                'status' => $activeImport->status->value,
                'statusLabel' => $activeImport->status->label(),
                'inProgress' => $activeImport->status->isInProgress(),
                'totalRows' => $activeImport->total_rows,
                'validRows' => $activeImport->valid_rows,
                'errorRows' => $activeImport->error_rows,
                'importedRows' => $activeImport->imported_rows,
                'errorSummary' => $activeImport->error_summary,
                'completedAtHuman' => $activeImport->completed_at?->diffForHumans(),
                'canConfirm' => $user->can('update', $activeImport)
                    && $activeImport->status === StudentImportStatus::PreviewReady
                    && $activeImport->valid_rows > 0,
            ],
            'rows' => $previewRows === null ? [] : collect($previewRows->items())->map(fn (StudentImportRow $row): array => [
                'id' => $row->id,
                'rowNumber' => $row->row_number,
                'studentNumber' => $row->raw_data['student_number'] ?? '—',
                'name' => trim(($row->raw_data['first_name'] ?? '').' '.($row->raw_data['last_name'] ?? '')) ?: '—',
                'sectionName' => $row->raw_data['section_name'] ?? '—',
                'isValid' => $row->is_valid,
                'statusLabel' => $row->is_valid ? $row->status->label() : 'Invalid',
                'notes' => $row->errors ? implode(' ', $row->errors) : 'Ready',
            ])->values(),
            'pagination' => $previewRows === null ? null : [
                'currentPage' => $previewRows->currentPage(),
                'lastPage' => $previewRows->lastPage(),
                'total' => $previewRows->total(),
                'from' => $previewRows->firstItem(),
                'to' => $previewRows->lastItem(),
            ],
            'rowFilter' => $rowFilter,
            'recentImports' => $recentImports->map(fn (StudentImport $import): array => [
                'id' => $import->id,
                'originalFilename' => $import->original_filename,
                'statusLabel' => $import->status->label(),
                'importedRows' => $import->imported_rows,
                'totalRows' => $import->total_rows,
                'errorRows' => $import->error_rows,
                'uploadedByName' => $import->uploadedBy?->name,
            ])->values(),
        ]);
    }

    public function store(Request $request, TenantContext $tenantContext): RedirectResponse
    {
        Gate::authorize('create', StudentImport::class);

        $school = $tenantContext->school();

        if ($school === null) {
            abort(403);
        }

        $validated = $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ]);

        $path = $validated['csv_file']->store("imports/{$school->id}", config('filesystems.default'));

        $import = StudentImport::query()->create([
            'school_id' => $school->id,
            'uploaded_by_user_id' => $request->user()?->id,
            'original_filename' => $validated['csv_file']->getClientOriginalName(),
            'storage_path' => $path,
            'status' => StudentImportStatus::PendingPreview,
        ]);

        ParseStudentImportPreviewJob::dispatch($import->id, $school->id);

        return redirect()
            ->route('students.imports.index', ['import' => $import->id])
            ->with('status', 'CSV uploaded — parsing preview...');
    }

    public function confirm(StudentImport $studentImport): RedirectResponse
    {
        Gate::authorize('update', $studentImport);

        if ($studentImport->status !== StudentImportStatus::PreviewReady || $studentImport->valid_rows === 0) {
            return back()->with('status', 'Nothing to import.');
        }

        $studentImport->update(['status' => StudentImportStatus::Processing]);

        CommitStudentImportJob::dispatch($studentImport->id, $studentImport->school_id);

        return back()->with('status', 'Import started.');
    }

    public function template(): StreamedResponse
    {
        Gate::authorize('create', StudentImport::class);

        return response()->streamDownload(function (): void {
            $output = fopen('php://output', 'w');

            fputcsv($output, StudentImportCsvValidator::TEMPLATE_HEADERS, ',', '"', '');
            fputcsv($output, [
                'STU-2026-101',
                'Elena',
                'Reyes',
                'elena.reyes@example.edu',
                '2026-2027',
                'G7',
                'Section A',
                'Carlos',
                'Reyes',
                'carlos.reyes@example.com',
                '555-0144',
                'father',
            ], ',', '"', '');

            fclose($output);
        }, 'student_import_template.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function errors(StudentImport $studentImport): StreamedResponse
    {
        Gate::authorize('view', $studentImport);

        $errorRows = $studentImport->rows()
            ->where('is_valid', false)
            ->orderBy('row_number')
            ->get();

        $rawHeaders = [];
        if ($errorRows->isNotEmpty()) {
            $rawHeaders = array_keys($errorRows->first()->raw_data ?? []);
        }

        return response()->streamDownload(function () use ($errorRows, $rawHeaders): void {
            $output = fopen('php://output', 'w');

            fputcsv($output, ['row_number', 'errors', ...$rawHeaders], ',', '"', '');

            foreach ($errorRows as $row) {
                $rawData = $row->raw_data ?? [];
                $cells = [
                    (string) $row->row_number,
                    StudentImportCsvValidator::sanitizeCsvCell(implode(' | ', $row->errors ?? [])),
                ];

                foreach ($rawHeaders as $header) {
                    $cells[] = StudentImportCsvValidator::sanitizeCsvCell((string) ($rawData[$header] ?? ''));
                }

                fputcsv($output, $cells, ',', '"', '');
            }

            fclose($output);
        }, "student-import-{$studentImport->id}-errors.csv", [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
