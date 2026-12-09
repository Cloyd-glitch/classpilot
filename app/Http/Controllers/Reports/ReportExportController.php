<?php

namespace App\Http\Controllers\Reports;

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
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportExportController extends Controller
{
    public function index(Request $request): View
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

        return view('reports.index', [
            'terms' => Term::query()->with('schoolYear')->whereHas('schoolYear')->orderByDesc('is_current')->orderBy('sequence')->get(),
            'sections' => $sections,
            'students' => Student::query()
                ->when(! $isAdmin, fn ($query) => $query->whereIn('section_id', $sections->modelKeys()))
                ->orderBy('last_name')
                ->orderBy('first_name')
                ->get(),
            'schoolClasses' => SchoolClass::query()
                ->with(['term.schoolYear', 'section', 'subject'])
                ->whereHas('term.schoolYear')
                ->when(! $isAdmin, fn ($query) => $query->where('teacher_id', $user->id))
                ->latest()
                ->get(),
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
