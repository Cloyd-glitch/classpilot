<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\SchoolClass;
use App\Models\User;

class SchoolClassPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(UserRole::SchoolAdmin, UserRole::Teacher);
    }

    public function view(User $user, SchoolClass $schoolClass): bool
    {
        if ($user->school_id !== $schoolClass->school_id) {
            return false;
        }

        if ($user->isSchoolAdmin()) {
            return true;
        }

        return $user->isTeacher() && $schoolClass->teacher_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->isSchoolAdmin();
    }

    public function update(User $user, SchoolClass $schoolClass): bool
    {
        return $user->isSchoolAdmin() && $user->school_id === $schoolClass->school_id;
    }

    public function delete(User $user, SchoolClass $schoolClass): bool
    {
        return $user->isSchoolAdmin() && $user->school_id === $schoolClass->school_id;
    }

    public function manageAttendance(User $user, SchoolClass $schoolClass): bool
    {
        return $this->view($user, $schoolClass);
    }

    public function manageGradebook(User $user, SchoolClass $schoolClass): bool
    {
        return $this->view($user, $schoolClass);
    }
}
