<?php

namespace App\Jobs;

use App\Enums\AttendanceStatus;
use App\Models\AttendanceRecord;
use App\Models\School;
use App\Notifications\StudentAbsenceNotification;
use App\Services\TenantContext;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Notification;

class NotifyGuardiansOfAbsenceJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $attendanceRecordId,
        public readonly int $schoolId,
    ) {}

    public function handle(TenantContext $tenantContext): void
    {
        $school = School::query()->find($this->schoolId);

        if ($school === null || ! $school->is_active) {
            return;
        }

        $tenantContext->runForSchool($school, function () use ($school): void {
            $record = AttendanceRecord::query()
                ->with(['student.guardians', 'schoolClass.subject', 'schoolClass.teacher', 'attendanceSession'])
                ->find($this->attendanceRecordId);

            if (
                $record === null
                || $record->status !== AttendanceStatus::Absent
                || $record->notified_at !== null
                || $record->student === null
                || $record->schoolClass === null
                || $record->attendanceSession === null
            ) {
                return;
            }

            $emailsSent = 0;

            foreach ($record->student->guardians as $guardian) {
                if (empty($guardian->email)) {
                    continue;
                }

                Notification::route('mail', $guardian->email)->notify(
                    new StudentAbsenceNotification(
                        schoolName: $school->name,
                        studentName: $record->student->fullName(),
                        subjectName: $record->schoolClass->subject->name,
                        recordedDate: $record->attendanceSession->recorded_date->toFormattedDateString(),
                        teacherName: $record->schoolClass->teacher->name,
                    ),
                );
                $emailsSent++;
            }

            if ($emailsSent > 0) {
                $record->forceFill(['notified_at' => now()])->saveQuietly();
            }
        });
    }
}
