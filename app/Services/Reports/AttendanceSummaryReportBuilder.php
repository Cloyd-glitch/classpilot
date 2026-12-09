<?php

namespace App\Services\Reports;

use App\Enums\EnrollmentStatus;
use App\Models\AttendanceSession;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\Attendance\AttendanceSummaryService;
use Carbon\CarbonInterface;

class AttendanceSummaryReportBuilder
{
    public function __construct(
        private readonly AttendanceSummaryService $attendanceSummaryService,
    ) {}

    /**
     * Build per-student attendance counts for a class, optionally limited to an inclusive date range.
     * Archived students who have records in range stay listed so the rows always add up to the class total.
     *
     * @return array{
     *   rows: list<array{student: Student, summary: array{present: int, late: int, absent: int, excused: int, total: int, rate: float|null}}>,
     *   totals: array{present: int, late: int, absent: int, excused: int, total: int, rate: float|null},
     *   session_count: int
     * }
     */
    public function build(SchoolClass $schoolClass, ?CarbonInterface $from = null, ?CarbonInterface $to = null): array
    {
        $summaries = $this->attendanceSummaryService->forClass($schoolClass, $from, $to);

        $students = Student::query()
            ->withTrashed()
            ->where(function ($query) use ($schoolClass, $summaries): void {
                $query
                    ->where(fn ($enrolled) => $enrolled
                        ->whereNull('deleted_at')
                        ->whereHas('enrollments', fn ($enrollments) => $enrollments
                            ->where('school_class_id', $schoolClass->id)
                            ->where('status', '!=', EnrollmentStatus::Dropped)))
                    ->orWhereIn('id', $summaries->keys()->all());
            })
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();

        $rows = $students
            ->map(fn (Student $student): array => [
                'student' => $student,
                'summary' => $summaries->get($student->id) ?? $this->attendanceSummaryService->emptySummary(),
            ])
            ->values()
            ->all();

        $sessionCount = AttendanceSession::query()
            ->where('school_class_id', $schoolClass->id)
            ->when($from !== null, fn ($query) => $query->whereDate('recorded_date', '>=', $from->toDateString()))
            ->when($to !== null, fn ($query) => $query->whereDate('recorded_date', '<=', $to->toDateString()))
            ->count();

        return [
            'rows' => $rows,
            'totals' => $this->attendanceSummaryService->combine(array_column($rows, 'summary')),
            'session_count' => $sessionCount,
        ];
    }
}
