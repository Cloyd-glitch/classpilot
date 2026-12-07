<?php

namespace App\Http\Controllers\Academics;

use App\Enums\EnrollmentStatus;
use App\Enums\StudentStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Academics\StoreSchoolClassRequest;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Term;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SchoolClassController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', SchoolClass::class);

        /** @var User $user */
        $user = $request->user();

        $classesQuery = SchoolClass::query()
            ->with(['term.schoolYear', 'section.gradeLevel', 'subject', 'teacher'])
            ->latest();

        if ($user->isTeacher()) {
            $classesQuery->where('teacher_id', $user->id);
        }

        $isAdmin = $user->isSchoolAdmin();

        return view('academics.classes.index', [
            'schoolClasses' => $classesQuery->get(),
            'terms' => $isAdmin ? Term::query()->with('schoolYear')->orderByDesc('is_current')->orderBy('sequence')->get() : collect(),
            'sections' => $isAdmin ? Section::query()->with(['schoolYear', 'gradeLevel'])->orderBy('name')->get() : collect(),
            'subjects' => $isAdmin ? Subject::query()->where('is_active', true)->orderBy('code')->get() : collect(),
            'teachers' => $isAdmin
                ? User::query()->where('is_active', true)->whereIn('role', [UserRole::Teacher->value, UserRole::SchoolAdmin->value])->orderBy('name')->get()
                : collect(),
        ]);
    }

    public function store(StoreSchoolClassRequest $request): RedirectResponse
    {
        $schoolClass = SchoolClass::query()->create($request->validated());

        return redirect()->route('classes.show', $schoolClass)->with('status', 'Class created.');
    }

    public function show(Request $request, SchoolClass $schoolClass): View
    {
        Gate::authorize('view', $schoolClass);

        $schoolClass->load([
            'term.schoolYear',
            'section.gradeLevel',
            'subject',
            'teacher',
            'enrollments' => fn ($query) => $query->with('student.section')->orderBy('status'),
        ]);

        $enrolledStudentIds = $schoolClass->enrollments
            ->where('status', EnrollmentStatus::Enrolled)
            ->pluck('student_id')
            ->all();

        $availableStudents = $request->user()->isSchoolAdmin()
            ? Student::query()
                ->where('status', StudentStatus::Active)
                ->whereNotIn('id', $enrolledStudentIds)
                ->orderBy('last_name')
                ->orderBy('first_name')
                ->get()
            : collect();

        return view('academics.classes.show', [
            'schoolClass' => $schoolClass,
            'availableStudents' => $availableStudents,
        ]);
    }

    public function destroy(SchoolClass $schoolClass): RedirectResponse
    {
        Gate::authorize('delete', $schoolClass);

        $schoolClass->delete();

        return redirect()->route('classes.index')->with('status', 'Class archived.');
    }
}
