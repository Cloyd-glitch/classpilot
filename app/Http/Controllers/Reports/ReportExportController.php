<?php

namespace App\Http\Controllers\Reports;

use App\Enums\ReportExportStatus;
use App\Enums\ReportType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Reports\StoreReportExportRequest;
use App\Models\ReportExport;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\Term;
use App\Models\User;
use App\Services\Reports\ReportExportRequester;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportExportController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', ReportExport::class);

        /** @var User $user */
        $user = $request->user();
        $isAdmin = $user->isSchoolAdmin();

        $sections = Section::query()
            ->with(['schoolYear', 'gradeLevel'])
            ->whereHas('schoolYear')
            ->when(! $isAdmin, fn ($query) => $query->where('adviser_user_id', $user->id))
            ->orderBy('name')
            ->get();

        $exports = ReportExport::query()
            ->with('requestedBy')
            ->latest('id')
            ->when(! $isAdmin, fn ($query) => $query->where('requested_by_user_id', $user->id))
            ->paginate(10)
            ->withQueryString();

        $exports->setCollection(
            $exports->getCollection()
                ->filter(fn (ReportExport $reportExport): bool => $user->can('view', $reportExport))
                ->values(),
        );

        return Inertia::render('reports/Index', [
            'isAdmin' => $isAdmin,
            'retentionDays' => (int) config('reports.retention_days'),
            'terms' => Term::query()
                ->with('schoolYear')
                ->whereHas('schoolYear')
                ->orderByDesc('is_current')
                ->orderBy('sequence')
                ->get()
                ->map(fn (Term $term): array => [
                    'id' => $term->id,
                    'label' => "{$term->schoolYear->name} — {$term->name}",
                ])
                ->values(),
            'sections' => $sections
                ->map(fn (Section $section): array => [
                    'id' => $section->id,
                    'label' => "{$section->gradeLevel->code} · {$section->name} ({$section->schoolYear->name})",
                ])
                ->values(),
            'students' => Student::query()
                ->when(! $isAdmin, fn ($query) => $query->whereIn('section_id', $sections->modelKeys()))
                ->orderBy('last_name')
                ->orderBy('first_name')
                ->get()
                ->map(fn (Student $student): array => [
                    'id' => $student->id,
                    'label' => "{$student->last_name}, {$student->first_name} ({$student->student_number})",
                ])
                ->values(),
            'schoolClasses' => SchoolClass::query()
                ->with(['term.schoolYear', 'section', 'subject'])
                ->whereHas('term.schoolYear')
                ->when(! $isAdmin, fn ($query) => $query->where('teacher_id', $user->id))
                ->latest()
                ->get()
                ->map(fn (SchoolClass $schoolClass): array => [
                    'id' => $schoolClass->id,
                    'label' => "{$schoolClass->subject->code} · {$schoolClass->section->name} ({$schoolClass->term->schoolYear->name} — {$schoolClass->term->name})",
                ])
                ->values(),
            'reportExports' => [
                'data' => $exports->getCollection()->map(fn (ReportExport $reportExport): array => [
                    'id' => $reportExport->id,
                    'title' => $reportExport->title,
                    'typeLabel' => $reportExport->type->label(),
                    'dateRange' => $reportExport->date_from !== null || $reportExport->date_to !== null
                        ? ($reportExport->date_from?->toFormattedDateString() ?? 'Start').' – '.($reportExport->date_to?->toFormattedDateString() ?? 'Today')
                        : null,
                    'requestedAt' => $reportExport->created_at->diffForHumans(),
                    'requestedByName' => $reportExport->requestedBy instanceof User
                        ? $reportExport->requestedBy->name
                        : 'Unknown',
                    'status' => $reportExport->status->value,
                    'statusLabel' => $reportExport->status->label(),
                    'isInProgress' => $reportExport->status->isInProgress(),
                    'isCompleted' => $reportExport->status === ReportExportStatus::Completed,
                    'errorMessage' => $reportExport->error_message,
                    'isDownloadable' => $reportExport->isDownloadable(),
                    'downloadUrl' => route('reports.download', $reportExport),
                ])->values(),
                'currentPage' => $exports->currentPage(),
                'lastPage' => $exports->lastPage(),
                'hasExportsInProgress' => $exports->getCollection()->contains(
                    fn (ReportExport $reportExport): bool => $reportExport->status->isInProgress(),
                ),
            ],
        ]);
    }

    public function store(StoreReportExportRequest $request, ReportExportRequester $requester): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($request->reportType() === ReportType::AttendanceSummary) {
            $requester->attendanceSummary(
                $user,
                $request->schoolClass(),
                $request->date('date_from'),
                $request->date('date_to'),
            );
        } elseif (($student = $request->student()) !== null) {
            $requester->reportCardForStudent($user, $student, $request->term());
        } else {
            $requester->reportCardsForSection($user, $request->section(), $request->term());
        }

        return redirect()->route('reports.index')->with('status', 'Report queued. It will be ready to download shortly.');
    }

    public function download(ReportExport $reportExport): StreamedResponse
    {
        Gate::authorize('view', $reportExport);

        abort_unless($reportExport->isDownloadable(), 404);

        $disk = Storage::disk($reportExport->disk);

        abort_unless($disk->exists($reportExport->storage_path), 404);

        return $disk->download($reportExport->storage_path, $reportExport->filename ?? 'report.pdf', [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function destroy(ReportExport $reportExport): RedirectResponse
    {
        Gate::authorize('delete', $reportExport);

        $reportExport->delete();

        return back()->with('status', 'Report deleted.');
    }
}
