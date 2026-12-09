<?php

namespace App\Policies;

use App\Models\School;
use App\Models\User;

class SchoolPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function toggleActive(User $user, School $school): bool
    {
        return $user->isSuperAdmin();
    }

    public function viewSettings(User $user, School $school): bool
    {
        return $user->isSchoolAdmin() && $user->school_id === $school->id;
    }

    public function updateSettings(User $user, School $school): bool
    {
        return $user->isSchoolAdmin() && $user->school_id === $school->id;
    }

    public function manageBilling(User $user, School $school): bool
    {
        return $user->isSchoolAdmin() && $user->school_id === $school->id;
    }
}
