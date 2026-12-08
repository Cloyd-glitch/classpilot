<?php

namespace App\Services\Attendance;

use App\Enums\AttendanceStatus;
use App\Models\AttendanceRecord;
use App\Models\SchoolClass;
use App\Models\Student;
use Illuminate\Support\Collection;

class AttendanceSummaryService
{
    /**
     * Compute per-student attendance counts and attendance rate for a class.
     *
     * @return Collection<int, array{present: int, late: int, absent: int, excused: int, total: int, rate: float|null}>
     */
    public function forClass(SchoolClass $schoolClass): Collection
    {
        $rows = AttendanceRecord::query()
            ->where('school_class_id', $schoolClass->id)
            ->selectRaw('student_id, status, COUNT(*) as aggregate')
            ->groupBy('student_id', 'status')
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
