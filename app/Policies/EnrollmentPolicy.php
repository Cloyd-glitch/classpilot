<?php

namespace App\Policies;

use App\Models\Enrollment;
use App\Models\SchoolClass;
use App\Models\User;

class EnrollmentPolicy
{
    public function create(User $user, ?SchoolClass $schoolClass = null): bool
    {
        if (! $user->isSchoolAdmin()) {
            return false;
        }

        return $schoolClass === null || $user->school_id === $schoolClass->school_id;
    }

    public function update(User $user, Enrollment $enrollment): bool
    {
        return $user->isSchoolAdmin() && $user->school_id === $enrollment->school_id;
    }

    public function delete(User $user, Enrollment $enrollment): bool
    {
        return $user->isSchoolAdmin() && $user->school_id === $enrollment->school_id;
    }
}
