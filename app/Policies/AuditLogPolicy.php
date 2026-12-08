<?php

namespace App\Policies;

use App\Models\AuditLog;
use App\Models\User;

class AuditLogPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSchoolAdmin();
    }

    public function view(User $user, AuditLog $auditLog): bool
    {
        return $user->isSchoolAdmin() && $user->school_id === $auditLog->school_id;
    }
}
