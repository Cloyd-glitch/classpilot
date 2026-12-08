<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\SchoolEvent;
use App\Models\User;
use App\Services\Communication\TenantScopeVisibility;

class SchoolEventPolicy
{
    public function __construct(
        private readonly TenantScopeVisibility $visibility,
    ) {}

    public function viewAny(User $user): bool
    {
        return ! $user->isSuperAdmin() && $user->school_id !== null && $user->is_active;
    }

    public function view(User $user, SchoolEvent $schoolEvent): bool
    {
        return $this->visibility->canViewEvent($user, $schoolEvent);
    }

    public function create(User $user): bool
    {
        return $user->is_active
            && $user->school_id !== null
            && $user->hasRole(UserRole::SchoolAdmin, UserRole::Teacher);
    }

    public function update(User $user, SchoolEvent $schoolEvent): bool
    {
        if (! $user->is_active || $user->school_id === null || $user->school_id !== $schoolEvent->school_id) {
            return false;
        }

        if ($user->isSchoolAdmin()) {
            return true;
        }

        return $user->isTeacher()
            && $schoolEvent->created_by_user_id === $user->id
            && $this->visibility->canManageEventScope(
                $user,
                $schoolEvent->section_id !== null ? (int) $schoolEvent->section_id : null,
                $schoolEvent->school_class_id !== null ? (int) $schoolEvent->school_class_id : null,
            );
    }

    public function delete(User $user, SchoolEvent $schoolEvent): bool
    {
        return $this->update($user, $schoolEvent);
    }
}
