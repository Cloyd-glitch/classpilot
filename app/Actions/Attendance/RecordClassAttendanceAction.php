<?php

namespace App\Actions\Attendance;

use App\Enums\AttendanceStatus;
use App\Enums\EnrollmentStatus;
use App\Jobs\NotifyGuardiansOfAbsenceJob;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\Enrollment;
use App\Models\SchoolClass;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecordClassAttendanceAction
{
    /**
     * Save or update attendance records for a class on a given date and queue absence notifications.
     *
     * @param  array<int, array{status: string|AttendanceStatus, remarks?: string|null}>  $entries
     *
     * @throws ValidationException
     */
    public function execute(
        SchoolClass $schoolClass,
        User $actor,
        CarbonInterface|string $recordedDate,
        array $entries,
        ?string $notes = null,
    ): AttendanceSession {
        $dateString = $recordedDate instanceof CarbonInterface
            ? $recordedDate->toDateString()
            : $recordedDate;

        $enrolledIds = Enrollment::query()
            ->where('school_class_id', $schoolClass->id)
            ->where('status', EnrollmentStatus::Enrolled)
            ->pluck('student_id')
            ->all();

        foreach (array_keys($entries) as $studentId) {
            if (! in_array((int) $studentId, $enrolledIds, true)) {
                throw ValidationException::withMessages([
                    'entries' => 'One or more students are not actively enrolled in this class.',
                ]);
            }
        }

        $recordIdsToNotify = [];

        $session = DB::transaction(function () use ($schoolClass, $actor, $dateString, $entries, $notes, &$recordIdsToNotify): AttendanceSession {
            $session = AttendanceSession::query()->firstOrNew([
                'school_id' => $schoolClass->school_id,
                'school_class_id' => $schoolClass->id,
                'recorded_date' => $dateString,
            ]);

            $session->recorded_by_user_id = $actor->id;
            $session->notes = $notes !== null && trim($notes) !== '' ? trim($notes) : null;
            $session->save();

            foreach ($entries as $studentId => $entry) {
                $status = $entry['status'] instanceof AttendanceStatus
                    ? $entry['status']
                    : AttendanceStatus::from($entry['status']);

                $remarks = isset($entry['remarks']) && trim((string) $entry['remarks']) !== ''
                    ? trim((string) $entry['remarks'])
                    : null;

                $record = AttendanceRecord::query()->firstOrNew([
                    'school_id' => $schoolClass->school_id,
                    'attendance_session_id' => $session->id,
                    'student_id' => (int) $studentId,
                ]);

                $record->school_class_id = $schoolClass->id;
                $record->recorded_by_user_id = $actor->id;
                $record->status = $status;
                $record->remarks = $remarks;

                if ($status !== AttendanceStatus::Absent) {
                    $record->notified_at = null;
                }

                $record->save();

                if ($status === AttendanceStatus::Absent && $record->notified_at === null) {
                    $recordIdsToNotify[] = $record->id;
                }
            }

            return $session;
        });

        if ($recordIdsToNotify !== []) {
            $schoolId = $schoolClass->school_id;

            DB::afterCommit(function () use ($recordIdsToNotify, $schoolId): void {
                foreach ($recordIdsToNotify as $recordId) {
                    NotifyGuardiansOfAbsenceJob::dispatch($recordId, $schoolId);
                }
            });
        }

        return $session;
    }
}
