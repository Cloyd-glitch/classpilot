<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Scopes\SchoolScope;
use App\Models\Student;
use App\Models\User;

class StudentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(UserRole::SchoolAdmin, UserRole::Teacher);
    }

    public function viewPortal(User $user): bool
    {
        return $user->is_active
            && $user->school_id !== null
            && $user->hasRole(UserRole::Student, UserRole::Parent);
    }

    public function view(User $user, Student $student): bool
    {
        if ($user->school_id !== $student->school_id) {
            return false;
        }

        if ($user->isSchoolAdmin()) {
            return true;
        }

        if ($user->isTeacher()) {
            return $student->enrollments()
                ->withoutGlobalScope(SchoolScope::class)
                ->where('enrollments.school_id', $student->school_id)
                ->whereHas('schoolClass', fn ($query) => $query
                    ->withoutGlobalScope(SchoolScope::class)
                    ->where('school_classes.school_id', $student->school_id)
                    ->where('teacher_id', $user->id))
                ->exists();
        }

        if ($user->isParent()) {
            return $student->guardians()
                ->withoutGlobalScope(SchoolScope::class)
                ->where('guardians.school_id', $student->school_id)
                ->where('user_id', $user->id)
                ->exists();
        }

        if ($user->isStudent()) {
            return $student->user_id === $user->id;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->isSchoolAdmin();
    }

    public function update(User $user, Student $student): bool
    {
        return $user->isSchoolAdmin() && $user->school_id === $student->school_id;
    }

    public function delete(User $user, Student $student): bool
    {
        return $user->isSchoolAdmin() && $user->school_id === $student->school_id;
    }
}
