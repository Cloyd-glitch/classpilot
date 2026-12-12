<?php

namespace App\Http\Controllers\Academics;

use App\Enums\EnrollmentStatus;
use App\Enums\StudentStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Academics\StoreSchoolClassRequest;
use App\Models\Enrollment;
use App\Models\SchoolClass;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Term;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class SchoolClassController extends Controller
{
    public function index(Request $request): Response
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

        $schoolClasses = $classesQuery->get();
        $isAdmin = $user->isSchoolAdmin();

        return Inertia::render('academics/classes/Index', [
            'schoolClasses' => $schoolClasses->map(fn (SchoolClass $class): array => [
                'id' => $class->id,
                'subjectCode' => $class->subject->code,
                'subjectName' => $class->subject->name,
                'gradeLevelName' => $class->section->gradeLevel->name,
                'sectionName' => $class->section->name,
                'termName' => $class->term->name,
                'schoolYearName' => $class->term->schoolYear->name,
                'teacherName' => $class->teacher->name,
                'room' => $class->room,
                'canDelete' => $user->can('delete', $class),
            ])->values(),
            'terms' => $isAdmin
                ? Term::query()->with('schoolYear')->orderByDesc('is_current')->orderBy('sequence')->get()
                    ->map(fn (Term $term): array => [
                        'id' => $term->id,
                        'label' => "{$term->schoolYear->name} — {$term->name}",
                    ])->values()
                : [],
            'sections' => $isAdmin
                ? Section::query()->with(['schoolYear', 'gradeLevel'])->orderBy('name')->get()
                    ->map(fn (Section $section): array => [
                        'id' => $section->id,
                        'label' => "{$section->gradeLevel->code} · {$section->name} ({$section->schoolYear->name})",
                    ])->values()
                : [],
            'subjects' => $isAdmin
                ? Subject::query()->where('is_active', true)->orderBy('code')->get()
                    ->map(fn (Subject $subject): array => [
                        'id' => $subject->id,
                        'label' => "{$subject->code} · {$subject->name}",
                    ])->values()
                : [],
            'teachers' => $isAdmin
                ? User::query()->where('is_active', true)->whereIn('role', [UserRole::Teacher->value, UserRole::SchoolAdmin->value])->orderBy('name')->get()
                    ->map(fn (User $teacher): array => [
                        'id' => $teacher->id,
                        'name' => $teacher->name,
                    ])->values()
                : [],
            'canCreate' => $user->can('create', SchoolClass::class),
            'canViewAcademicSetup' => $user->can('viewAny', SchoolYear::class),
            'isAdmin' => $isAdmin,
        ]);
    }

    public function store(StoreSchoolClassRequest $request): RedirectResponse
    {
        $schoolClass = SchoolClass::query()->create($request->validated());

        return redirect()->route('classes.show', $schoolClass)->with('status', 'Class created.');
    }

    public function show(Request $request, SchoolClass $schoolClass): Response
    {
        Gate::authorize('view', $schoolClass);

        $schoolClass->load([
            'term.schoolYear',
            'section.gradeLevel',
            'subject',
            'teacher',
            'enrollments' => fn ($query) => $query->with('student.section')->orderBy('status'),
        ]);

        /** @var User $user */
        $user = $request->user();

        $enrolledStudentIds = $schoolClass->enrollments
            ->where('status', EnrollmentStatus::Enrolled)
            ->pluck('student_id')
            ->all();

        $availableStudents = $user->isSchoolAdmin()
            ? Student::query()
                ->where('status', StudentStatus::Active)
                ->whereNotIn('id', $enrolledStudentIds)
                ->orderBy('last_name')
                ->orderBy('first_name')
                ->get()
                ->map(fn (Student $student): array => [
                    'id' => $student->id,
                    'label' => "{$student->last_name}, {$student->first_name} ({$student->student_number})",
                ])->values()
            : collect();

        return Inertia::render('academics/classes/Show', [
            'schoolClass' => [
                'id' => $schoolClass->id,
                'subjectCode' => $schoolClass->subject->code,
                'subjectName' => $schoolClass->subject->name,
                'gradeLevelName' => $schoolClass->section->gradeLevel->name,
                'sectionName' => $schoolClass->section->name,
                'termName' => $schoolClass->term->name,
                'schoolYearName' => $schoolClass->term->schoolYear->name,
                'teacherName' => $schoolClass->teacher->name,
                'room' => $schoolClass->room,
            ],
            'enrollments' => $schoolClass->enrollments->map(fn (Enrollment $enrollment): array => [
                'id' => $enrollment->id,
                'studentId' => $enrollment->student_id,
                'studentNumber' => $enrollment->student->student_number,
                'studentName' => "{$enrollment->student->last_name}, {$enrollment->student->first_name}",
                'sectionName' => $enrollment->student->section?->name,
                'status' => $enrollment->status->value,
                'statusLabel' => $enrollment->status->label(),
                'canDrop' => $enrollment->status === EnrollmentStatus::Enrolled && $user->can('update', $enrollment),
            ])->values(),
            'availableStudents' => $availableStudents,
            'canManageAttendance' => $user->can('manageAttendance', $schoolClass),
            'canManageGradebook' => $user->can('manageGradebook', $schoolClass),
            'canCreateEnrollment' => $user->can('create', [Enrollment::class, $schoolClass]),
        ]);
    }

    public function destroy(SchoolClass $schoolClass): RedirectResponse
    {
        Gate::authorize('delete', $schoolClass);

        $schoolClass->delete();

        return redirect()->route('classes.index')->with('status', 'Class archived.');
    }
}
