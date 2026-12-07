<?php

namespace App\Http\Controllers\Students;

use App\Http\Controllers\Controller;
use App\Models\StudentImport;
use App\Services\Students\StudentImportCsvValidator;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentImportController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', StudentImport::class);

        return view('students.imports.index');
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
