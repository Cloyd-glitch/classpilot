<?php

namespace App\Policies;

use App\Models\Assessment;
use App\Models\User;

class AssessmentPolicy
{
    public function manage(User $user, Assessment $assessment): bool
    {
        if ($user->school_id !== $assessment->school_id) {
            return false;
        }

        if ($user->isSchoolAdmin()) {
            return true;
        }

        return $user->isTeacher() && $assessment->schoolClass?->teacher_id === $user->id;
    }
}
