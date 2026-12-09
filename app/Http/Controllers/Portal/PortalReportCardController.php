<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Http\Requests\Reports\StorePortalReportCardRequest;
use App\Models\Student;
use App\Models\User;
use App\Services\Reports\ReportExportRequester;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class PortalReportCardController extends Controller
{
    public function store(StorePortalReportCardRequest $request, ReportExportRequester $requester): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $student = Student::query()->findOrFail($request->integer('student_id'));
        Gate::authorize('view', $student);

        $requester->reportCardForStudent($user, $student, $request->term());

        return redirect()
            ->route('portal.index', ['student_id' => $student->id])
            ->with('status', 'Report card queued. It will be ready to download shortly.');
    }
}
