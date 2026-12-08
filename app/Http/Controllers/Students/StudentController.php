<?php

namespace App\Http\Controllers\Students;

use App\Actions\Students\UpsertStudentWithGuardianAction;
use App\Enums\GuardianRelationship;
use App\Enums\StudentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Students\StoreStudentRequest;
use App\Http\Requests\Students\UpdateStudentRequest;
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
use Illuminate\View\View;

class StudentController extends Controller
{
    public function index(Request $request): View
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

        $sections = Section::query()
            ->with(['gradeLevel', 'schoolYear'])
            ->orderBy('name')
            ->get();

        return view('students.index', [
            'students' => $studentsQuery->paginate(25)->withQueryString(),
            'sections' => $sections,
            'relationships' => GuardianRelationship::cases(),
            'search' => $search,
            'selectedSectionId' => $sectionId,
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
        Student $student,
        AttendanceSummaryService $attendanceSummaryService,
        TermGradeCalculator $termGradeCalculator,
    ): View {
        Gate::authorize('view', $student);

        $student->load([
            'section.gradeLevel',
            'section.schoolYear',
            'guardians',
            'enrollments.schoolClass.subject',
            'enrollments.schoolClass.term',
            'enrollments.schoolClass.teacher',
        ]);

        $termGrades = $student->enrollments->mapWithKeys(
            fn ($enrollment): array => [
                $enrollment->school_class_id => $termGradeCalculator->calculateForStudent($enrollment->schoolClass, $student),
            ],
        );

        return view('students.show', [
            'student' => $student,
            'attendanceSummary' => $attendanceSummaryService->forStudent($student),
            'termGrades' => $termGrades,
            'sections' => Section::query()->with(['gradeLevel', 'schoolYear'])->orderBy('name')->get(),
            'statuses' => StudentStatus::cases(),
            'relationships' => GuardianRelationship::cases(),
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
