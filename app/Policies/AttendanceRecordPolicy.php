<?php

namespace App\Policies;

use App\Models\AttendanceRecord;
use App\Models\User;

class AttendanceRecordPolicy
{
    public function delete(User $user, AttendanceRecord $record): bool
    {
        if ($user->school_id !== $record->school_id) {
            return false;
        }

        if ($user->isSchoolAdmin()) {
            return true;
        }

        return $user->isTeacher() && $record->schoolClass?->teacher_id === $user->id;
    }
}
