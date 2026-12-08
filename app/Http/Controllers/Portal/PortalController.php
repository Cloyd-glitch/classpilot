<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\User;
use App\Services\Portal\StudentPortalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PortalController extends Controller
{
    public function index(Request $request, StudentPortalService $portalService): View
    {
        Gate::authorize('viewPortal', Student::class);

        /** @var User $user */
        $user = $request->user();
        $students = $portalService->accessibleStudents($user);

        $selectedStudent = null;
        $requestedStudentId = $request->integer('student_id');

        if ($requestedStudentId > 0) {
            $selectedStudent = Student::query()->findOrFail($requestedStudentId);
            Gate::authorize('view', $selectedStudent);
        } elseif ($students->isNotEmpty()) {
            $selectedStudent = $students->first();
            Gate::authorize('view', $selectedStudent);
        }

        return view('portal.index', [
            'user' => $user,
            'students' => $students,
            'selectedStudent' => $selectedStudent,
            'portalData' => $selectedStudent !== null
                ? $portalService->buildForStudent($selectedStudent)
                : null,
        ]);
    }
}
