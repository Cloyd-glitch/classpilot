<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Announcement;
use App\Models\User;
use App\Services\Communication\TenantScopeVisibility;

class AnnouncementPolicy
{
    public function __construct(
        private readonly TenantScopeVisibility $visibility,
    ) {}

    public function viewAny(User $user): bool
    {
        return ! $user->isSuperAdmin() && $user->school_id !== null && $user->is_active;
    }

    public function view(User $user, Announcement $announcement): bool
    {
        return $this->visibility->canViewAnnouncement($user, $announcement);
    }

    public function create(User $user): bool
    {
        return $user->is_active
            && $user->school_id !== null
            && $user->hasRole(UserRole::SchoolAdmin, UserRole::Teacher);
    }

    public function update(User $user, Announcement $announcement): bool
    {
        if (! $user->is_active || $user->school_id === null || $user->school_id !== $announcement->school_id) {
            return false;
        }

        if ($user->isSchoolAdmin()) {
            return true;
        }

        return $user->isTeacher()
            && $announcement->author_user_id === $user->id
            && $this->visibility->canManageAnnouncementScope(
                $user,
                $announcement->audience,
                $announcement->section_id !== null ? (int) $announcement->section_id : null,
                $announcement->school_class_id !== null ? (int) $announcement->school_class_id : null,
            );
    }

    public function delete(User $user, Announcement $announcement): bool
    {
        return $this->update($user, $announcement);
    }
}
