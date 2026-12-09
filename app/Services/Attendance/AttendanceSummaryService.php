<?php

namespace App\Services\Attendance;

use App\Enums\AttendanceStatus;
use App\Models\AttendanceRecord;
use App\Models\SchoolClass;
use App\Models\Student;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class AttendanceSummaryService
{
    /**
     * Compute per-student attendance counts and attendance rate for a class, optionally limited to a date range.
     *
     * @return Collection<int, array{present: int, late: int, absent: int, excused: int, total: int, rate: float|null}>
     */
    public function forClass(SchoolClass $schoolClass, ?CarbonInterface $from = null, ?CarbonInterface $to = null): Collection
    {
        $rows = $this->recordsBetween($from, $to)
            ->where('attendance_records.school_class_id', $schoolClass->id)
            ->selectRaw('attendance_records.student_id, attendance_records.status, COUNT(*) as aggregate')
            ->groupBy('attendance_records.student_id', 'attendance_records.status')
            ->get();

        return $this->aggregateByGroup($rows, 'student_id');
    }

    /**
     * Compute overall attendance summary counts and rate for a single student across all classes.
     *
     * @return array{present: int, late: int, absent: int, excused: int, total: int, rate: float|null}
     */
    public function forStudent(Student $student): array
    {
        $rows = AttendanceRecord::query()
            ->where('student_id', $student->id)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->get();

        return $this->summarizeRows($rows);
    }

    /**
     * Compute attendance summaries per student and class, so callers can total only the classes that apply to each student.
     *
     * @param  list<int>  $studentIds
     * @param  list<int>  $schoolClassIds
     * @return Collection<int, Collection<int, array{present: int, late: int, absent: int, excused: int, total: int, rate: float|null}>>
     */
    public function forStudentsByClass(array $studentIds, array $schoolClassIds): Collection
    {
        if ($studentIds === [] || $schoolClassIds === []) {
            return collect();
        }

        return AttendanceRecord::query()
            ->whereIn('student_id', $studentIds)
            ->whereIn('school_class_id', $schoolClassIds)
            ->selectRaw('student_id, school_class_id, status, COUNT(*) as aggregate')
            ->groupBy('student_id', 'school_class_id', 'status')
            ->get()
            ->groupBy('student_id')
            ->map(fn (Collection $studentRows): Collection => $this->aggregateByGroup($studentRows, 'school_class_id'));
    }

    /**
     * Combine several summaries into one total with a recomputed attendance rate.
     *
     * @param  iterable<array{present: int, late: int, absent: int, excused: int, total: int, rate: float|null}>  $summaries
     * @return array{present: int, late: int, absent: int, excused: int, total: int, rate: float|null}
     */
    public function combine(iterable $summaries): array
    {
        $counts = array_fill_keys(array_column(AttendanceStatus::cases(), 'value'), 0);

        foreach ($summaries as $summary) {
            foreach (array_keys($counts) as $statusKey) {
                $counts[$statusKey] += $summary[$statusKey];
            }
        }

        return $this->summarizeCounts($counts);
    }

    /**
     * @return array{present: int, late: int, absent: int, excused: int, total: int, rate: float|null}
     */
    public function emptySummary(): array
    {
        return $this->combine([]);
    }

    /**
     * Attendance records whose (non-deleted) session falls inside the optional inclusive date range.
     *
     * @return Builder<AttendanceRecord>
     */
    private function recordsBetween(?CarbonInterface $from, ?CarbonInterface $to): Builder
    {
        $query = AttendanceRecord::query();

        if ($from === null && $to === null) {
            return $query;
        }

        return $query
            ->join('attendance_sessions', 'attendance_sessions.id', '=', 'attendance_records.attendance_session_id')
            ->whereNull('attendance_sessions.deleted_at')
            ->when($from !== null, fn (Builder $builder) => $builder->whereDate('attendance_sessions.recorded_date', '>=', $from->toDateString()))
            ->when($to !== null, fn (Builder $builder) => $builder->whereDate('attendance_sessions.recorded_date', '<=', $to->toDateString()));
    }

    /**
     * @param  Collection<int, AttendanceRecord>  $rows
     * @return Collection<int, array{present: int, late: int, absent: int, excused: int, total: int, rate: float|null}>
     */
    private function aggregateByGroup(Collection $rows, string $groupKey): Collection
    {
        return $rows->groupBy($groupKey)->map(fn (Collection $groupRows): array => $this->summarizeRows($groupRows));
    }

    /**
     * @param  Collection<int, AttendanceRecord>  $rows
     * @return array{present: int, late: int, absent: int, excused: int, total: int, rate: float|null}
     */
    private function summarizeRows(Collection $rows): array
    {
        $counts = [
            AttendanceStatus::Present->value => 0,
            AttendanceStatus::Late->value => 0,
            AttendanceStatus::Absent->value => 0,
            AttendanceStatus::Excused->value => 0,
        ];

        foreach ($rows as $row) {
            $statusKey = $row->status instanceof AttendanceStatus ? $row->status->value : (string) $row->status;
            if (array_key_exists($statusKey, $counts)) {
                $counts[$statusKey] = (int) $row->getAttribute('aggregate');
            }
        }

        return $this->summarizeCounts($counts);
    }

    /**
     * @param  array<string, int>  $counts
     * @return array{present: int, late: int, absent: int, excused: int, total: int, rate: float|null}
     */
    private function summarizeCounts(array $counts): array
    {
        $total = array_sum($counts);
        $attended = $counts[AttendanceStatus::Present->value] + $counts[AttendanceStatus::Late->value];
        $countable = $total - $counts[AttendanceStatus::Excused->value];

        return [
            'present' => $counts[AttendanceStatus::Present->value],
            'late' => $counts[AttendanceStatus::Late->value],
            'absent' => $counts[AttendanceStatus::Absent->value],
            'excused' => $counts[AttendanceStatus::Excused->value],
            'total' => $total,
            'rate' => $countable > 0 ? round(($attended / $countable) * 100, 1) : null,
        ];
    }
}
