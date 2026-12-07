<?php

namespace App\Actions\Tenancy;

use App\Enums\UserRole;
use App\Models\Invitation;
use App\Models\School;
use App\Models\User;
use App\Notifications\SchoolInvitationNotification;
use App\Services\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use InvalidArgumentException;

class CreateInvitationAction
{
    public function __construct(
        private readonly TenantContext $tenantContext,
    ) {}

    /**
     * Create or refresh a pending invitation and queue the invitation email.
     *
     * @return array{invitation: Invitation, plain_token: string}
     */
    public function execute(School $school, User $invitedBy, string $email, UserRole $role): array
    {
        if ($role === UserRole::SuperAdmin) {
            throw new InvalidArgumentException('Super admin accounts cannot be invited via school invitations.');
        }

        $normalizedEmail = Str::lower(trim($email));
        $plainToken = Str::random(64);
        $expiresAt = now()->addDays(7);

        $invitation = DB::transaction(function () use ($school, $invitedBy, $normalizedEmail, $role, $plainToken, $expiresAt): Invitation {
            return $this->tenantContext->runForSchool($school, function () use ($school, $invitedBy, $normalizedEmail, $role, $plainToken, $expiresAt): Invitation {
                return Invitation::query()->updateOrCreate(
                    [
                        'school_id' => $school->id,
                        'email' => $normalizedEmail,
                        'accepted_at' => null,
                    ],
                    [
                        'invited_by_user_id' => $invitedBy->id,
                        'role' => $role,
                        'token_hash' => hash('sha256', $plainToken),
                        'expires_at' => $expiresAt,
                    ],
                );
            });
        });

        $this->dispatchNotification($school, $invitedBy, $invitation, $plainToken);

        return [
            'invitation' => $invitation,
            'plain_token' => $plainToken,
        ];
    }

    /**
     * Rotate the invitation token, extend expiration, and re-queue the email notification.
     *
     * @return array{invitation: Invitation, plain_token: string}
     */
    public function resend(Invitation $invitation, User $actor): array
    {
        $plainToken = Str::random(64);
        $expiresAt = now()->addDays(7);

        $school = $invitation->school;

        $invitation->update([
            'invited_by_user_id' => $actor->id,
            'token_hash' => hash('sha256', $plainToken),
            'expires_at' => $expiresAt,
        ]);

        $this->dispatchNotification($school, $actor, $invitation, $plainToken);

        return [
            'invitation' => $invitation,
            'plain_token' => $plainToken,
        ];
    }

    private function dispatchNotification(School $school, User $invitedBy, Invitation $invitation, string $plainToken): void
    {
        $acceptUrl = route('invitations.show', ['token' => $plainToken]);

        DB::afterCommit(function () use ($school, $invitedBy, $invitation, $acceptUrl): void {
            Notification::route('mail', $invitation->email)->notify(
                new SchoolInvitationNotification(
                    schoolName: $school->name,
                    inviterName: $invitedBy->name,
                    roleLabel: $invitation->role->label(),
                    acceptUrl: $acceptUrl,
                    expiresAt: $invitation->expires_at,
                ),
            );
        });
    }
}
