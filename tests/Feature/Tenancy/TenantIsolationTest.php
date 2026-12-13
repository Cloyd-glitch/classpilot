<?php

use App\Enums\UserRole;
use App\Models\Invitation;
use App\Models\School;
use App\Models\User;
use App\Services\TenantContext;
use Inertia\Testing\AssertableInertia as Assert;

it('fails closed when querying tenant-owned models without an active school context', function (): void {
    $school = School::factory()->create();
    $admin = User::factory()->forSchool($school)->schoolAdmin()->create();
    Invitation::factory()->forSchool($school, $admin)->create();

    app(TenantContext::class)->clear();

    expect(User::query()->count())->toBe(0)
        ->and(Invitation::query()->count())->toBe(0);

    app(TenantContext::class)->runForSchool($school, function (): void {
        expect(User::query()->count())->toBe(1)
            ->and(Invitation::query()->count())->toBe(1);
    });
});

it('isolates school data across all tenant endpoints with 404 or 403', function (): void {
    $schoolA = School::factory()->create(['name' => 'Alpha Academy', 'slug' => 'alpha']);
    $schoolB = School::factory()->create(['name' => 'Beta High', 'slug' => 'beta']);

    $adminA = User::factory()->forSchool($schoolA)->schoolAdmin()->create(['name' => 'Admin Alpha']);
    $adminB = User::factory()->forSchool($schoolB)->schoolAdmin()->create(['name' => 'Admin Beta']);
    $teacherB = User::factory()->forSchool($schoolB)->teacher()->create(['name' => 'Teacher Beta']);

    $inviteA = Invitation::factory()->forSchool($schoolA, $adminA)->create(['email' => 'invite-a@alpha.test']);
    $inviteB = Invitation::factory()->forSchool($schoolB, $adminB)->create(['email' => 'invite-b@beta.test']);

    // School A dashboard and team view only show School A data
    $this->actingAs($adminA)
        ->get('/dashboard')
        ->assertOk()
        ->assertSee('Alpha Academy')
        ->assertDontSee('Beta High');

    $this->actingAs($adminA)
        ->get('/team')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tenancy/Team')
            ->where('schoolName', 'Alpha Academy')
            ->where('members', fn ($members) => collect($members)->pluck('name')->contains('Admin Alpha')
                && collect($members)->pluck('name')->doesntContain('Admin Beta')
                && collect($members)->pluck('name')->doesntContain('Teacher Beta'))
            ->where('pendingInvitations', fn ($invitations) => collect($invitations)->pluck('email')->contains('invite-a@alpha.test')
                && collect($invitations)->pluck('email')->doesntContain('invite-b@beta.test')));

    // School A admin cannot modify School B members
    $this->actingAs($adminA)
        ->patch("/team/members/{$teacherB->id}", [
            'role' => UserRole::SchoolAdmin->value,
            'is_active' => false,
        ])
        ->assertNotFound();

    expect($teacherB->fresh()->role)->toBe(UserRole::Teacher)
        ->and($teacherB->fresh()->is_active)->toBeTrue();

    // School A admin cannot resend or revoke School B invitations
    $this->actingAs($adminA)
        ->post("/invitations/{$inviteB->id}/resend")
        ->assertNotFound();

    $this->actingAs($adminA)
        ->delete("/invitations/{$inviteB->id}")
        ->assertNotFound();

    app(TenantContext::class)->runForSchool($schoolB, function () use ($inviteB): void {
        expect(Invitation::query()->find($inviteB->id))->not->toBeNull();
    });

    // School A admin settings update only affects School A
    $this->actingAs($adminA)
        ->patch('/settings/school', [
            'name' => 'Alpha Academy Updated',
            'timezone' => 'UTC',
        ])
        ->assertRedirect('/settings/school');

    expect($schoolA->fresh()->name)->toBe('Alpha Academy Updated')
        ->and($schoolB->fresh()->name)->toBe('Beta High');
});

it('blocks authenticated users from accessing another schools subdomain', function (): void {
    config(['app.domain' => 'classpilot.test']);

    $schoolA = School::factory()->create(['slug' => 'alpha']);
    $schoolB = School::factory()->create(['slug' => 'beta']);

    $adminA = User::factory()->forSchool($schoolA)->schoolAdmin()->create();
    $teacherB = User::factory()->forSchool($schoolB)->teacher()->create();

    $this->actingAs($adminA)
        ->get('http://beta.classpilot.test/dashboard')
        ->assertForbidden();

    $this->actingAs($adminA)
        ->get('http://beta.classpilot.test/team')
        ->assertForbidden();

    $this->actingAs($adminA)
        ->get('http://beta.classpilot.test/settings/school')
        ->assertForbidden();

    $this->actingAs($adminA)
        ->patch("http://beta.classpilot.test/team/members/{$teacherB->id}", [
            'role' => UserRole::Student->value,
            'is_active' => false,
        ])
        ->assertForbidden();
});

it('forbids tenant users from accessing super admin endpoints', function (): void {
    $school = School::factory()->create();
    $roles = [
        User::factory()->forSchool($school)->schoolAdmin()->create(),
        User::factory()->forSchool($school)->teacher()->create(),
        User::factory()->forSchool($school)->student()->create(),
        User::factory()->forSchool($school)->parent()->create(),
    ];

    foreach ($roles as $user) {
        $this->actingAs($user)->get('/admin/schools')->assertForbidden();
        $this->actingAs($user)->patch("/admin/schools/{$school->id}/toggle")->assertForbidden();
    }

    expect($school->fresh()->is_active)->toBeTrue();
});

it('enforces cross-tenant boundaries directly in policies', function (): void {
    $schoolA = School::factory()->create();
    $schoolB = School::factory()->create();

    $adminA = User::factory()->forSchool($schoolA)->schoolAdmin()->create();
    $memberB = User::factory()->forSchool($schoolB)->teacher()->create();
    $inviteB = Invitation::factory()->forSchool($schoolB)->create();

    expect($adminA->can('update', $memberB))->toBeFalse()
        ->and($adminA->can('delete', $inviteB))->toBeFalse()
        ->and($adminA->can('resend', $inviteB))->toBeFalse()
        ->and($adminA->can('viewSettings', $schoolB))->toBeFalse()
        ->and($adminA->can('updateSettings', $schoolB))->toBeFalse();
});
