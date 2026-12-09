<?php

namespace App\Services\Reports;

use App\Enums\EnrollmentStatus;
use App\Models\Enrollment;
use App\Models\Section;
use App\Models\Student;
use App\Models\Term;
use App\Services\Attendance\AttendanceSummaryService;
use App\Services\Grades\TermGradeCalculator;
use Illuminate\Support\Collection;

class ReportCardBuilder
{
    public function __construct(
        private readonly TermGradeCalculator $termGradeCalculator,
        private readonly AttendanceSummaryService $attendanceSummaryService,
    ) {}

    /**
     * Build one report card per student for a term, using published assessments only.
     * Given a section, each card is limited to that section's classes, so a section export
     * never carries grades or attendance from classes outside the section it was authorized for.
     *
     * @param  Collection<int, Student>  $students
     * @return list<array{
     *   student: Student,
     *   section: Section|null,
     *   subjects: list<array{code: string, name: string, teacher: string, percentage: float|null, letter_grade: string|null, categories: list<array{name: string, weight: float, percentage: float|null}>}>,
     *   general_average: float|null,
     *   attendance: array{present: int, late: int, absent: int, excused: int, total: int, rate: float|null}
     * }>
     */
    public function build(Term $term, Collection $students, ?Section $section = null): array
    {
        $students->loadMissing(['section.gradeLevel']);
        $studentIds = $students->pluck('id')->all();

        $enrollments = $studentIds === []
            ? collect()
            : Enrollment::query()
                ->with(['schoolClass.subject', 'schoolClass.teacher', 'schoolClass.section.gradeLevel'])
                ->whereIn('student_id', $studentIds)
                ->where('status', '!=', EnrollmentStatus::Dropped)
                ->whereHas('schoolClass', fn ($query) => $query
                    ->where('term_id', $term->id)
                    ->when($section !== null, fn ($classes) => $classes->where('section_id', $section->id)))
                ->get();

        $classes = $enrollments->pluck('schoolClass')->unique('id')->keyBy('id');

        $gradesByClass = $classes->map(
            fn ($schoolClass): Collection => $this->termGradeCalculator->calculateForClass($schoolClass, onlyPublished: true),
        );

        $attendanceByStudent = $this->attendanceSummaryService->forStudentsByClass(
            $studentIds,
            $classes->keys()->all(),
        );

        $enrollmentsByStudent = $enrollments->groupBy('student_id');

        return $students
            ->map(function (Student $student) use ($enrollmentsByStudent, $gradesByClass, $attendanceByStudent, $section): array {
                $studentEnrollments = $enrollmentsByStudent->get($student->id, collect());

                $subjects = $studentEnrollments
                    ->map(function (Enrollment $enrollment) use ($student, $gradesByClass): array {
                        $schoolClass = $enrollment->schoolClass;
                        $grade = $gradesByClass->get($schoolClass->id)?->get($student->id)
                            ?? $this->termGradeCalculator->calculateForStudent($schoolClass, $student, onlyPublished: true);

                        return [
                            'code' => (string) $schoolClass->subject->code,
                            'name' => (string) $schoolClass->subject->name,
                            'teacher' => (string) ($schoolClass->teacher?->name ?? '—'),
                            'percentage' => $grade['percentage'],
                            'letter_grade' => $grade['letter_grade'],
                            'categories' => array_values(array_map(
                                static fn (array $category): array => [
                                    'name' => $category['name'],
                                    'weight' => $category['weight'],
                                    'percentage' => $category['percentage'],
                                ],
                                $grade['categories'],
                            )),
                        ];
                    })
                    ->sortBy('code')
                    ->values()
                    ->all();

                $graded = array_values(array_filter(
                    array_column($subjects, 'percentage'),
                    static fn (?float $percentage): bool => $percentage !== null,
                ));

                return [
                    'student' => $student,
                    'section' => $section ?? $this->termSection($studentEnrollments) ?? $student->section,
                    'subjects' => $subjects,
                    'general_average' => $graded !== [] ? round(array_sum($graded) / count($graded), 2) : null,
                    'attendance' => $this->attendanceSummaryService->combine(
                        $attendanceByStudent
                            ->get($student->id, collect())
                            ->only($studentEnrollments->pluck('school_class_id')->all()),
                    ),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * The section the student attended most classes in during the term, which may differ from their current section.
     *
     * @param  Collection<int, Enrollment>  $enrollments
     */
    private function termSection(Collection $enrollments): ?Section
    {
        return $enrollments
            ->map(fn (Enrollment $enrollment): ?Section => $enrollment->schoolClass->section)
            ->filter()
            ->groupBy('id')
            ->sortByDesc(fn (Collection $sections): int => $sections->count())
            ->first()
            ?->first();
    }
}
