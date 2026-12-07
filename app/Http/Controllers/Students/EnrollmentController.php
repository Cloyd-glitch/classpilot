<?php

namespace App\Http\Controllers\Students;

use App\Actions\Students\EnrollSectionStudentsAction;
use App\Enums\EnrollmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Students\StoreEnrollmentRequest;
use App\Models\Enrollment;
use App\Models\SchoolClass;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class EnrollmentController extends Controller
{
    public function store(
        StoreEnrollmentRequest $request,
        SchoolClass $schoolClass,
        EnrollSectionStudentsAction $action,
    ): RedirectResponse {
        $student = Student::query()->findOrFail($request->integer('student_id'));

        $action->enrollStudent($schoolClass, $student);

        return redirect()->route('classes.show', $schoolClass)
            ->with('status', "Enrolled {$student->fullName()} in {$schoolClass->subject->name}.");
    }

    public function syncSection(
        SchoolClass $schoolClass,
        EnrollSectionStudentsAction $action,
    ): RedirectResponse {
        Gate::authorize('create', [Enrollment::class, $schoolClass]);

        $added = $action->syncFromSection($schoolClass);

        return redirect()->route('classes.show', $schoolClass)
            ->with('status', "Enrolled {$added} section student(s) into {$schoolClass->subject->name}.");
    }

    public function drop(SchoolClass $schoolClass, Enrollment $enrollment): RedirectResponse
    {
        Gate::authorize('update', $enrollment);

        if ($enrollment->school_class_id !== $schoolClass->id) {
            abort(404);
        }

        $enrollment->update([
            'status' => EnrollmentStatus::Dropped,
            'dropped_at' => now(),
        ]);

        return redirect()->route('classes.show', $schoolClass)
            ->with('status', 'Student dropped from class.');
    }
}
