<?php

namespace App\Policies\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

trait AuthorizesSchoolAdminResource
{
    public function viewAny(User $user): bool
    {
        return $user->isSchoolAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isSchoolAdmin();
    }

    public function view(User $user, Model $record): bool
    {
        return $user->isSchoolAdmin() && $user->school_id === $record->getAttribute('school_id');
    }

    public function update(User $user, Model $record): bool
    {
        return $user->isSchoolAdmin() && $user->school_id === $record->getAttribute('school_id');
    }

    public function delete(User $user, Model $record): bool
    {
        return $user->isSchoolAdmin() && $user->school_id === $record->getAttribute('school_id');
    }
}
