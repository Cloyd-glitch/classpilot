<?php

use App\Enums\UserRole;
use App\Models\Invitation;
use App\Models\School;
use App\Models\Scopes\SchoolScope;
use App\Models\User;
use App\Notifications\SchoolInvitationNotification;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

it('allows a school admin to send a queued invitation with hashed token storage', function (): void {
    Notification::fake();

    $school = School::factory()->create(['name' => 'Maple Grove School']);
    $admin = User::factory()->forSchool($school)->schoolAdmin()->create();

    $this->actingAs($admin)
        ->post('/invitations', [
            'email' => 'NewTeacher@Maple.edu',
            'role' => UserRole::Teacher->value,
        ])
        ->assertRedirect('/team');

    $invitation = Invitation::query()
        ->withoutGlobalScope(SchoolScope::class)
        ->where('school_id', $school->id)
        ->where('email', 'newteacher@maple.edu')
        ->first();

    expect($invitation)->not->toBeNull()
        ->and($invitation->role)->toBe(UserRole::Teacher)
        ->and($invitation->accepted_at)->toBeNull()
        ->and(strlen($invitation->token_hash))->toBe(64);

    Notification::assertSentOnDemand(
        SchoolInvitationNotification::class,
        function (SchoolInvitationNotification $notification, array $channels, AnonymousNotifiable $notifiable) use ($invitation): bool {
            $token = basename((string) parse_url($notification->acceptUrl, PHP_URL_PATH));

            return $notifiable->routes['mail'] === 'newteacher@maple.edu'
                && hash('sha256', $token) === $invitation->token_hash
                && $notification->schoolName === 'Maple Grove School';
        },
    );
});

it('rejects inviting a super admin role or an existing user email', function (): void {
    Notification::fake();

    $school = School::factory()->create();
    $admin = User::factory()->forSchool($school)->schoolAdmin()->create();
    User::factory()->forSchool($school)->teacher()->create(['email' => 'taken@maple.edu']);

    $this->actingAs($admin)
        ->post('/invitations', [
            'email' => 'someone@maple.edu',
            'role' => UserRole::SuperAdmin->value,
        ])
        ->assertSessionHasErrors('role');

    $this->actingAs($admin)
        ->post('/invitations', [
            'email' => 'taken@maple.edu',
            'role' => UserRole::Teacher->value,
        ])
        ->assertSessionHasErrors('email');

    Notification::assertNothingSent();
});

it('allows an invitee to accept a valid invitation and prevents token reuse', function (): void {
    $school = School::factory()->create();
    $admin = User::factory()->forSchool($school)->schoolAdmin()->create();
    $plainToken = 'valid-secret-invitation-token-123456';

    $invitation = Invitation::factory()
        ->forSchool($school, $admin)
        ->withPlainToken($plainToken)
        ->create([
            'email' => 'invited.parent@example.com',
            'role' => UserRole::Parent,
        ]);

    $this->get("/invitations/{$plainToken}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/AcceptInvitation')
            ->where('isValid', true)
            ->where('invitation.email', 'invited.parent@example.com')
            ->where('invitation.schoolName', $school->name));

    $this->post("/invitations/{$plainToken}", [
        'name' => 'Jordan Guardian',
        'password' => 'StrongPass123!',
        'password_confirmation' => 'StrongPass123!',
    ])->assertRedirect('/dashboard');

    $this->assertAuthenticated();

    $createdUser = User::query()
        ->withoutGlobalScope(SchoolScope::class)
        ->where('email', 'invited.parent@example.com')
        ->first();

    expect($createdUser)->not->toBeNull()
        ->and($createdUser->school_id)->toBe($school->id)
        ->and($createdUser->role)->toBe(UserRole::Parent)
        ->and($invitation->fresh()->accepted_at)->not->toBeNull();

    // Cannot reuse the accepted token
    $this->post('/logout');
    $this->post("/invitations/{$plainToken}", [
        'name' => 'Attacker',
        'password' => 'StrongPass123!',
        'password_confirmation' => 'StrongPass123!',
    ])->assertSessionHasErrors('token');
});

it('rejects expired or unknown invitation tokens', function (): void {
    $school = School::factory()->create();
    $admin = User::factory()->forSchool($school)->schoolAdmin()->create();

    Invitation::factory()
        ->forSchool($school, $admin)
        ->withPlainToken('expired-token-123')
        ->expired()
        ->create();

    $this->get('/invitations/expired-token-123')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/AcceptInvitation')
            ->where('isValid', false));

    $this->post('/invitations/expired-token-123', [
        'name' => 'Late User',
        'password' => 'StrongPass123!',
        'password_confirmation' => 'StrongPass123!',
    ])->assertSessionHasErrors('token');

    $this->post('/invitations/does-not-exist', [
        'name' => 'Ghost User',
        'password' => 'StrongPass123!',
        'password_confirmation' => 'StrongPass123!',
    ])->assertSessionHasErrors('token');
});

it('allows a school admin to resend and revoke pending invitations', function (): void {
    Notification::fake();

    $school = School::factory()->create();
    $admin = User::factory()->forSchool($school)->schoolAdmin()->create();
    $invitation = Invitation::factory()
        ->forSchool($school, $admin)
        ->withPlainToken('old-token-value')
        ->create(['email' => 'pending@school.test']);

    $oldHash = $invitation->token_hash;

    $this->actingAs($admin)
        ->post("/invitations/{$invitation->id}/resend")
        ->assertRedirect('/team');

    expect($invitation->fresh()->token_hash)->not->toBe($oldHash);
    Notification::assertSentOnDemand(SchoolInvitationNotification::class);

    $this->actingAs($admin)
        ->delete("/invitations/{$invitation->id}")
        ->assertRedirect('/team');

    expect(
        Invitation::query()->withoutGlobalScope(SchoolScope::class)->find($invitation->id)
    )->toBeNull();
});

it('hides invitations from mismatched school subdomains', function (): void {
    config(['app.domain' => 'classpilot.test']);

    $schoolA = School::factory()->create(['slug' => 'north']);
    $schoolB = School::factory()->create(['slug' => 'south']);
    $adminA = User::factory()->forSchool($schoolA)->schoolAdmin()->create();

    Invitation::factory()
        ->forSchool($schoolA, $adminA)
        ->withPlainToken('north-only-token')
        ->create();

    $this->get('http://south.classpilot.test/invitations/north-only-token')
        ->assertNotFound();

    $this->post('http://south.classpilot.test/invitations/north-only-token', [
        'name' => 'Wrong Tenant',
        'password' => 'StrongPass123!',
        'password_confirmation' => 'StrongPass123!',
    ])->assertNotFound();
});
