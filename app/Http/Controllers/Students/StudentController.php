<?php

namespace App\Http\Controllers\Students;

use App\Actions\Students\UpsertStudentWithGuardianAction;
use App\Enums\GuardianRelationship;
use App\Enums\StudentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Students\StoreStudentRequest;
use App\Http\Requests\Students\UpdateStudentRequest;
use App\Models\Enrollment;
use App\Models\Guardian;
use App\Models\GuardianStudent;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use App\Services\Attendance\AttendanceSummaryService;
use App\Services\Grades\TermGradeCalculator;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class StudentController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Student::class);

        /** @var User $user */
        $user = $request->user();
        $search = trim($request->string('q')->toString());
        $sectionId = $request->integer('section_id');

        $studentsQuery = Student::query()
            ->with(['section.gradeLevel', 'guardians'])
            ->orderBy('last_name')
            ->orderBy('first_name');

        if ($user->isTeacher()) {
            $studentsQuery->whereHas('enrollments.schoolClass', fn ($query) => $query->where('teacher_id', $user->id));
        }

        if ($search !== '') {
            $needle = '%'.Str::lower($search).'%';
            $studentsQuery->where(function ($query) use ($needle): void {
                $query->whereRaw('LOWER(first_name) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(last_name) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(student_number) LIKE ?', [$needle]);
            });
        }

        if ($sectionId > 0) {
            $studentsQuery->where('section_id', $sectionId);
        }

        $paginator = $studentsQuery->paginate(25)->withQueryString();

        $sections = Section::query()
            ->with(['gradeLevel', 'schoolYear'])
            ->orderBy('name')
            ->get();

        return Inertia::render('students/Index', [
            'students' => collect($paginator->items())->map(fn (Student $student): array => [
                'id' => $student->id,
                'studentNumber' => $student->student_number,
                'name' => "{$student->last_name}, {$student->first_name}",
                'sectionLabel' => $student->section !== null
                    ? "{$student->section->gradeLevel->code} · {$student->section->name}"
                    : 'Unassigned',
                'guardians' => $student->guardians
                    ->map(fn (Guardian $guardian): string => $guardian->fullName())
                    ->implode(', '),
                'statusLabel' => $student->status->label(),
            ])->values(),
            'pagination' => [
                'currentPage' => $paginator->currentPage(),
                'lastPage' => $paginator->lastPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
            ],
            'sections' => $sections->map(fn (Section $section): array => [
                'id' => $section->id,
                'label' => "{$section->gradeLevel->code} · {$section->name} ({$section->schoolYear->name})",
            ])->values(),
            'search' => $search,
            'selectedSectionId' => $sectionId,
            'canCreate' => $user->can('create', Student::class),
        ]);
    }

    public function store(
        StoreStudentRequest $request,
        UpsertStudentWithGuardianAction $action,
        TenantContext $tenantContext,
    ): RedirectResponse {
        $student = $action->create($tenantContext->school(), $request->validated());

        return redirect()->route('students.show', $student)->with('status', "Added student {$student->fullName()}.");
    }

    public function show(
        Request $request,
        Student $student,
        AttendanceSummaryService $attendanceSummaryService,
        TermGradeCalculator $termGradeCalculator,
    ): Response {
        Gate::authorize('view', $student);

        /** @var User $user */
        $user = $request->user();

        $student->load([
            'section.gradeLevel',
            'section.schoolYear',
            'guardians',
            'enrollments.schoolClass.subject',
            'enrollments.schoolClass.term',
            'enrollments.schoolClass.teacher',
        ]);

        $enrollments = $student->enrollments
            ->map(function (Enrollment $enrollment) use ($termGradeCalculator, $student): ?array {
                $schoolClass = $enrollment->schoolClass;

                if ($schoolClass === null) {
                    return null;
                }

                $grade = $termGradeCalculator->calculateForStudent($schoolClass, $student);

                return [
                    'id' => $enrollment->id,
                    'subjectCode' => $schoolClass->subject->code,
                    'subjectName' => $schoolClass->subject->name,
                    'termName' => $schoolClass->term->name,
                    'teacherName' => $schoolClass->teacher->name,
                    'statusLabel' => $enrollment->status->label(),
                    'percentage' => $grade['percentage'],
                    'letterGrade' => $grade['letter_grade'],
                ];
            })
            ->filter()
            ->values();

        $sections = Section::query()->with(['gradeLevel', 'schoolYear'])->orderBy('name')->get();

        $guardianLinks = GuardianStudent::query()
            ->where('student_id', $student->id)
            ->get()
            ->keyBy('guardian_id');

        return Inertia::render('students/Show', [
            'student' => [
                'id' => $student->id,
                'studentNumber' => $student->student_number,
                'fullName' => $student->fullName(),
                'firstName' => $student->first_name,
                'lastName' => $student->last_name,
                'email' => $student->email,
                'status' => $student->status->value,
                'statusLabel' => $student->status->label(),
                'sectionId' => $student->section_id,
                'sectionLabel' => $student->section !== null
                    ? "{$student->section->gradeLevel->name} — {$student->section->name}"
                    : 'Unassigned',
            ],
            'attendanceSummary' => $attendanceSummaryService->forStudent($student),
            'guardians' => $student->guardians->map(function (Guardian $guardian) use ($guardianLinks): array {
                $link = $guardianLinks->get($guardian->id);

                return [
                    'id' => $guardian->id,
                    'name' => $guardian->fullName(),
                    'email' => $guardian->email,
                    'phone' => $guardian->phone,
                    'relationship' => $link?->relationship?->value,
                    'relationshipLabel' => $link?->relationship?->label(),
                ];
            })->values(),
            'enrollments' => $enrollments,
            'sections' => $sections->map(fn (Section $section): array => [
                'id' => $section->id,
                'label' => "{$section->gradeLevel->code} · {$section->name} ({$section->schoolYear->name})",
            ])->values(),
            'statuses' => collect(StudentStatus::cases())->map(fn (StudentStatus $status): array => [
                'value' => $status->value,
                'label' => $status->label(),
            ])->values(),
            'relationships' => collect(GuardianRelationship::cases())->map(fn (GuardianRelationship $rel): array => [
                'value' => $rel->value,
                'label' => $rel->label(),
            ])->values(),
            'canUpdate' => $user->can('update', $student),
            'canDelete' => $user->can('delete', $student),
        ]);
    }

    public function update(UpdateStudentRequest $request, Student $student): RedirectResponse
    {
        $student->update($request->validated());

        return redirect()->route('students.show', $student)->with('status', 'Student record updated.');
    }

    public function destroy(Student $student): RedirectResponse
    {
        Gate::authorize('delete', $student);

        $name = $student->fullName();
        $student->delete();

        return redirect()->route('students.index')->with('status', "Archived {$name}.");
    }
}
