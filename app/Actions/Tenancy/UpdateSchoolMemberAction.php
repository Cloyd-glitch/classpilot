<?php

namespace App\Actions\Tenancy;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class UpdateSchoolMemberAction
{
    /**
     * Update a school member's role and active status while ensuring at least one active admin remains.
     *
     * @throws ValidationException
     */
    public function execute(User $member, UserRole $role, bool $isActive): User
    {
        if ($role === UserRole::SuperAdmin) {
            throw ValidationException::withMessages([
                'role' => 'Super admin role cannot be assigned within a school.',
            ]);
        }

        $leavingAdminPool = $member->isSchoolAdmin()
            && ($role !== UserRole::SchoolAdmin || ! $isActive);

        if ($leavingAdminPool) {
            $remainingAdmins = User::query()
                ->where('school_id', $member->school_id)
                ->where('role', UserRole::SchoolAdmin)
                ->where('is_active', true)
                ->whereKeyNot($member->id)
                ->count();

            if ($remainingAdmins === 0) {
                throw ValidationException::withMessages([
                    'role' => 'A school must retain at least one active school administrator.',
                ]);
            }
        }

        $member->update([
            'role' => $role,
            'is_active' => $isActive,
        ]);

        return $member;
    }
}
