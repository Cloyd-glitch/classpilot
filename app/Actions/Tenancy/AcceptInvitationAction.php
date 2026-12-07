<?php

namespace App\Actions\Tenancy;

use App\Models\Invitation;
use App\Models\Scopes\SchoolScope;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AcceptInvitationAction
{
    public function __construct(
        private readonly TenantContext $tenantContext,
    ) {}

    /**
     * Validate an invitation token, create the tenant-scoped user, and mark the invitation accepted.
     *
     * @throws ValidationException
     */
    public function execute(string $plainToken, string $name, string $password): User
    {
        $tokenHash = hash('sha256', $plainToken);

        return DB::transaction(function () use ($tokenHash, $name, $password): User {
            /** @var Invitation|null $invitation */
            $invitation = Invitation::query()
                ->withoutGlobalScope(SchoolScope::class)
                ->with('school')
                ->where('token_hash', $tokenHash)
                ->lockForUpdate()
                ->first();

            if ($invitation === null || $invitation->accepted_at !== null || $invitation->expires_at->isPast()) {
                throw ValidationException::withMessages([
                    'token' => 'This invitation link is invalid or has expired.',
                ]);
            }

            $school = $invitation->school;

            if ($school === null || ! $school->is_active) {
                throw ValidationException::withMessages([
                    'token' => 'This school is no longer active.',
                ]);
            }

            $emailTaken = User::query()
                ->withoutGlobalScope(SchoolScope::class)
                ->where('email', $invitation->email)
                ->exists();

            if ($emailTaken) {
                throw ValidationException::withMessages([
                    'token' => 'An account with this email address already exists.',
                ]);
            }

            $user = $this->tenantContext->runForSchool($school, function () use ($invitation, $name, $password): User {
                return User::query()->create([
                    'school_id' => $invitation->school_id,
                    'name' => trim($name),
                    'email' => $invitation->email,
                    'password' => $password,
                    'role' => $invitation->role,
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]);
            });

            $invitation->forceFill(['accepted_at' => now()])->save();

            return $user;
        });
    }
}
