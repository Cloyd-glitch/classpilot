<?php

use App\Enums\UserRole;
use App\Models\Invitation;
use App\Models\School;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('forbids teachers, students, and parents from admin team and settings endpoints', function (): void {
    $school = School::factory()->create();
    $admin = User::factory()->forSchool($school)->schoolAdmin()->create();
    $invitation = Invitation::factory()->forSchool($school, $admin)->create();

    $nonAdminUsers = [
        User::factory()->forSchool($school)->teacher()->create(),
        User::factory()->forSchool($school)->student()->create(),
        User::factory()->forSchool($school)->parent()->create(),
    ];

    foreach ($nonAdminUsers as $user) {
        $this->actingAs($user)->get('/dashboard')->assertOk();
        $this->actingAs($user)->get('/team')->assertForbidden();
        $this->actingAs($user)->patch("/team/members/{$admin->id}", [
            'role' => UserRole::Student->value,
            'is_active' => false,
        ])->assertForbidden();
        $this->actingAs($user)->post('/invitations', [
            'email' => 'unauthorized@school.test',
            'role' => UserRole::Teacher->value,
        ])->assertForbidden();
        $this->actingAs($user)->post("/invitations/{$invitation->id}/resend")->assertForbidden();
        $this->actingAs($user)->delete("/invitations/{$invitation->id}")->assertForbidden();
        $this->actingAs($user)->get('/settings/school')->assertForbidden();
        $this->actingAs($user)->patch('/settings/school', [
            'name' => 'Hacked Name',
            'timezone' => 'UTC',
        ])->assertForbidden();
    }
});

it('allows a school admin to update member roles and school settings', function (): void {
    $school = School::factory()->create(['name' => 'Cedar School', 'timezone' => 'UTC']);
    $admin = User::factory()->forSchool($school)->schoolAdmin()->create();
    $teacher = User::factory()->forSchool($school)->teacher()->create();

    $this->actingAs($admin)
        ->patch("/team/members/{$teacher->id}", [
            'role' => UserRole::SchoolAdmin->value,
            'is_active' => true,
        ])
        ->assertRedirect('/team');

    expect($teacher->fresh()->role)->toBe(UserRole::SchoolAdmin);

    $this->actingAs($admin)
        ->get('/settings/school')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tenancy/Settings')
            ->where('school.name', 'Cedar School'));

    $this->actingAs($admin)
        ->patch('/settings/school', [
            'name' => 'Cedar Preparatory',
            'timezone' => 'Asia/Manila',
        ])
        ->assertRedirect('/settings/school');

    expect($school->fresh()->name)->toBe('Cedar Preparatory')
        ->and($school->fresh()->timezone)->toBe('Asia/Manila');
});

it('prevents demoting or deactivating the sole active school admin', function (): void {
    $school = School::factory()->create();
    $soleAdmin = User::factory()->forSchool($school)->schoolAdmin()->create();

    $this->actingAs($soleAdmin)
        ->patch("/team/members/{$soleAdmin->id}", [
            'role' => UserRole::Teacher->value,
            'is_active' => true,
        ])
        ->assertSessionHasErrors('role');

    $this->actingAs($soleAdmin)
        ->patch("/team/members/{$soleAdmin->id}", [
            'role' => UserRole::SchoolAdmin->value,
            'is_active' => false,
        ])
        ->assertSessionHasErrors('role');

    expect($soleAdmin->fresh()->role)->toBe(UserRole::SchoolAdmin)
        ->and($soleAdmin->fresh()->is_active)->toBeTrue();

    // Once a second active admin exists, the first can be demoted
    $secondAdmin = User::factory()->forSchool($school)->schoolAdmin()->create();

    $this->actingAs($secondAdmin)
        ->patch("/team/members/{$soleAdmin->id}", [
            'role' => UserRole::Teacher->value,
            'is_active' => true,
        ])
        ->assertRedirect('/team');

    expect($soleAdmin->fresh()->role)->toBe(UserRole::Teacher);
});

it('allows super admin to inspect and toggle schools while keeping tenant endpoints separated', function (): void {
    $school = School::factory()->create(['name' => 'Riverdale Academy']);
    $superAdmin = User::factory()->superAdmin()->create();

    $this->actingAs($superAdmin)
        ->get('/admin/schools')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/Schools')
            ->where('schools.0.name', 'Riverdale Academy'));

    $this->actingAs($superAdmin)
        ->patch("/admin/schools/{$school->id}/toggle")
        ->assertRedirect('/admin/schools');

    expect($school->fresh()->is_active)->toBeFalse();

    $this->actingAs($superAdmin)
        ->get('/dashboard')
        ->assertRedirect('/admin/schools');

    $this->actingAs($superAdmin)
        ->get('/team')
        ->assertForbidden();
});
