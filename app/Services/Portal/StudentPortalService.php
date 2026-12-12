<?php

namespace App\Services\Portal;

use App\Models\Assessment;
use App\Models\AssessmentScore;
use App\Models\AttendanceRecord;
use App\Models\Enrollment;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Services\Attendance\AttendanceSummaryService;
use App\Services\Communication\TenantScopeVisibility;
use App\Services\Grades\TermGradeCalculator;
use Illuminate\Support\Collection;

class StudentPortalService
{
    public function __construct(
        private readonly TenantScopeVisibility $visibility,
        private readonly AttendanceSummaryService $attendanceSummaryService,
        private readonly TermGradeCalculator $termGradeCalculator,
    ) {}

    /**
     * All students accessible inside the portal for the given Student or Parent user.
     *
     * @return Collection<int, Student>
     */
    public function accessibleStudents(User $user): Collection
    {
        $studentIds = $this->visibility->associatedStudentIdsFor($user);

        if ($studentIds === []) {
            return collect();
        }

        return Student::query()
            ->with(['section.gradeLevel', 'section.schoolYear'])
            ->whereIn('id', $studentIds)
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();
    }

    /**
     * Build complete read-only attendance, grades, published assessments, and guardian context for one student.
     *
     * @return array{
     *   student: Student,
     *   attendanceSummary: array{present: int, late: int, absent: int, excused: int, total: int, rate: float|null},
     *   attendanceHistory: Collection<int, AttendanceRecord>,
     *   classCards: Collection<int, array{
     *     enrollment_id: int,
     *     schoolClass: SchoolClass,
     *     status_label: string,
     *     gradeSummary: array{percentage: float|null, letter_grade: string|null, categories: array<int, array{category_id: int, name: string, weight: float, percentage: float|null, earned: float, max_points: float, graded_count: int, total_count: int}>},
     *     assessments: Collection<int, array{assessment: Assessment, score: AssessmentScore|null}>
     *   }>
     * }
     */
    public function buildForStudent(Student $student): array
    {
        $student->load([
            'section.gradeLevel',
            'section.schoolYear',
            'guardians',
            'enrollments.schoolClass.subject',
            'enrollments.schoolClass.term',
            'enrollments.schoolClass.teacher',
        ]);

        $attendanceSummary = $this->attendanceSummaryService->forStudent($student);

        $attendanceHistory = AttendanceRecord::query()
            ->select('attendance_records.*')
            ->join('attendance_sessions', 'attendance_sessions.id', '=', 'attendance_records.attendance_session_id')
            ->where('attendance_records.student_id', $student->id)
            ->whereNull('attendance_sessions.deleted_at')
            ->with(['attendanceSession', 'schoolClass.subject'])
            ->orderByDesc('attendance_sessions.recorded_date')
            ->orderByDesc('attendance_records.id')
            ->limit(30)
            ->get();

        $classIds = $student->enrollments->pluck('school_class_id')->all();

        /** @var Collection<int, Collection<int, Assessment>> $publishedAssessmentsByClass */
        $publishedAssessmentsByClass = $classIds === []
            ? collect()
            : Assessment::query()
                ->with('category')
                ->whereIn('school_class_id', $classIds)
                ->where('is_published', true)
                ->orderBy('due_date')
                ->orderBy('id')
                ->get()
                ->groupBy('school_class_id');

        /** @var Collection<int, AssessmentScore> $scoresByAssessment */
        $scoresByAssessment = $classIds === []
            ? collect()
            : AssessmentScore::query()
                ->where('student_id', $student->id)
                ->whereIn(
                    'assessment_id',
                    $publishedAssessmentsByClass->flatten()->pluck('id')->all(),
                )
                ->get()
                ->keyBy('assessment_id');

        $classCards = $student->enrollments->map(function (Enrollment $enrollment) use (
            $student,
            $publishedAssessmentsByClass,
            $scoresByAssessment,
        ): ?array {
            $schoolClass = $enrollment->schoolClass;

            if ($schoolClass === null) {
                return null;
            }

            $gradeSummary = $this->termGradeCalculator->calculateForStudent(
                $schoolClass,
                $student,
                onlyPublished: true,
            );

            $assessments = $publishedAssessmentsByClass
                ->get($schoolClass->id, collect())
                ->map(static fn (Assessment $assessment): array => [
                    'assessment' => $assessment,
                    'score' => $scoresByAssessment->get($assessment->id),
                ])
                ->values();

            return [
                'enrollment_id' => $enrollment->id,
                'schoolClass' => $schoolClass,
                'status_label' => $enrollment->status->label(),
                'gradeSummary' => $gradeSummary,
                'assessments' => $assessments,
            ];
        })->filter()->values();

        return [
            'student' => $student,
            'attendanceSummary' => $attendanceSummary,
            'attendanceHistory' => $attendanceHistory,
            'classCards' => $classCards,
        ];
    }
}
