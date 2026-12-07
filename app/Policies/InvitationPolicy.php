<?php

namespace App\Policies;

use App\Models\Invitation;
use App\Models\User;

class InvitationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSchoolAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isSchoolAdmin();
    }

    public function resend(User $user, Invitation $invitation): bool
    {
        return $user->isSchoolAdmin()
            && $user->school_id !== null
            && $user->school_id === $invitation->school_id
            && $invitation->accepted_at === null;
    }

    public function delete(User $user, Invitation $invitation): bool
    {
        return $user->isSchoolAdmin()
            && $user->school_id !== null
            && $user->school_id === $invitation->school_id
            && $invitation->accepted_at === null;
    }
}
