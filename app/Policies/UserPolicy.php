<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSchoolAdmin();
    }

    public function update(User $user, User $member): bool
    {
        return $user->isSchoolAdmin()
            && $user->school_id !== null
            && $user->school_id === $member->school_id
            && ! $member->isSuperAdmin();
    }
}
