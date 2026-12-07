<?php

namespace App\Http\Controllers\Students;

use App\Actions\Students\UpsertStudentWithGuardianAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Students\StoreGuardianLinkRequest;
use App\Models\Guardian;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class GuardianLinkController extends Controller
{
    public function store(
        StoreGuardianLinkRequest $request,
        Student $student,
        UpsertStudentWithGuardianAction $action,
    ): RedirectResponse {
        $action->attachGuardian($student, $request->validated());

        return redirect()->route('students.show', $student)->with('status', 'Guardian linked.');
    }

    public function destroy(Student $student, Guardian $guardian): RedirectResponse
    {
        Gate::authorize('update', $student);

        $student->guardians()->detach($guardian->id);

        return redirect()->route('students.show', $student)->with('status', 'Guardian unlinked.');
    }
}
