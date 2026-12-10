<?php

use App\Models\School;
use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Testing\AssertableInertia as Assert;

it('renders the login screen', function (): void {
    $this->get('/login')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('auth/Login'));
});

it('authenticates an active school user and redirects to dashboard', function (): void {
    $school = School::factory()->create();
    $user = User::factory()->forSchool($school)->teacher()->create([
        'email' => 'teacher@lincoln.test',
        'password' => 'SecretPass123!',
    ]);

    $this->post('/login', [
        'email' => 'TEACHER@lincoln.test',
        'password' => 'SecretPass123!',
    ])->assertRedirect('/dashboard');

    $this->assertAuthenticatedAs($user);
});

it('redirects super admins to platform school overview on login', function (): void {
    $superAdmin = User::factory()->superAdmin()->create([
        'email' => 'root@classpilot.test',
        'password' => 'SecretPass123!',
    ]);

    $this->post('/login', [
        'email' => 'root@classpilot.test',
        'password' => 'SecretPass123!',
    ])->assertRedirect('/admin/schools');

    $this->assertAuthenticatedAs($superAdmin);
});

it('rejects invalid credentials, inactive users, and inactive schools', function (): void {
    $school = School::factory()->create();
    User::factory()->forSchool($school)->teacher()->create([
        'email' => 'active@school.test',
        'password' => 'SecretPass123!',
    ]);

    $this->post('/login', [
        'email' => 'active@school.test',
        'password' => 'WrongPassword!',
    ])->assertSessionHasErrors('email');
    $this->assertGuest();

    User::factory()->forSchool($school)->inactive()->create([
        'email' => 'disabled@school.test',
        'password' => 'SecretPass123!',
    ]);

    $this->post('/login', [
        'email' => 'disabled@school.test',
        'password' => 'SecretPass123!',
    ])->assertSessionHasErrors('email');
    $this->assertGuest();

    $inactiveSchool = School::factory()->inactive()->create();
    User::factory()->forSchool($inactiveSchool)->schoolAdmin()->create([
        'email' => 'admin@closed.test',
        'password' => 'SecretPass123!',
    ]);

    $this->post('/login', [
        'email' => 'admin@closed.test',
        'password' => 'SecretPass123!',
    ])->assertSessionHasErrors('email');
    $this->assertGuest();
});

it('rate limits login attempts after five tries per minute', function (): void {
    RateLimiter::clear('throttle@school.test|127.0.0.1');

    for ($i = 0; $i < 5; $i++) {
        $this->post('/login', [
            'email' => 'throttle@school.test',
            'password' => 'wrong',
        ])->assertStatus(302);
    }

    $this->post('/login', [
        'email' => 'throttle@school.test',
        'password' => 'wrong',
    ])->assertStatus(429);
});

it('logs out a user who is deactivated mid-session', function (): void {
    $school = School::factory()->create();
    $user = User::factory()->forSchool($school)->teacher()->create();

    $this->actingAs($user)->get('/dashboard')->assertOk();

    $user->update(['is_active' => false]);

    $this->actingAs($user)->get('/dashboard')
        ->assertRedirect('/login');
    $this->assertGuest();
});

it('prevents logging into a school subdomain with credentials from another school', function (): void {
    config(['app.domain' => 'classpilot.test']);

    $schoolA = School::factory()->create(['slug' => 'alpha']);
    $schoolB = School::factory()->create(['slug' => 'beta']);

    $userA = User::factory()->forSchool($schoolA)->teacher()->create([
        'email' => 'alice@alpha.test',
        'password' => 'SecretPass123!',
    ]);

    $this->post('http://beta.classpilot.test/login', [
        'email' => 'alice@alpha.test',
        'password' => 'SecretPass123!',
    ])->assertSessionHasErrors('email');
    $this->assertGuest();

    $this->post('http://alpha.classpilot.test/login', [
        'email' => 'alice@alpha.test',
        'password' => 'SecretPass123!',
    ])->assertRedirect('http://alpha.classpilot.test/dashboard');
    $this->assertAuthenticatedAs($userA);
});

it('logs out and invalidates the session', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post('/logout')
        ->assertRedirect('/login');

    $this->assertGuest();
});
