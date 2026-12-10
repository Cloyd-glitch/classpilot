<?php

use App\Enums\UserRole;
use App\Models\School;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

it('renders the school registration page', function (): void {
    $this->get('/register-school')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/RegisterSchool')
            ->has('timezones'));
});

it('registers a new school and initial school admin', function (): void {
    Notification::fake();

    $response = $this->post('/register-school', [
        'school_name' => 'Oakridge High School',
        'school_slug' => 'oakridge-high',
        'timezone' => 'America/New_York',
        'name' => 'Morgan Principal',
        'email' => 'Morgan@Oakridge.edu',
        'password' => 'StrongPass123!',
        'password_confirmation' => 'StrongPass123!',
    ]);

    $response->assertRedirect('/dashboard');
    $this->assertAuthenticated();

    $admin = null;

    app(TenantContext::class)->withoutTenancy(function () use (&$admin): void {
        $school = School::query()->where('slug', 'oakridge-high')->first();
        expect($school)->not->toBeNull()
            ->and($school->name)->toBe('Oakridge High School')
            ->and($school->timezone)->toBe('America/New_York')
            ->and($school->is_active)->toBeTrue();

        $admin = User::query()->where('email', 'morgan@oakridge.edu')->first();
        expect($admin)->not->toBeNull()
            ->and($admin->school_id)->toBe($school->id)
            ->and($admin->role)->toBe(UserRole::SchoolAdmin)
            ->and($admin->is_active)->toBeTrue()
            ->and($admin->email_verified_at)->toBeNull()
            ->and(Hash::check('StrongPass123!', $admin->password))->toBeTrue();
    });

    expect($admin)->not->toBeNull();
    Notification::assertSentTo($admin, VerifyEmail::class);
});

it('rejects duplicate, reserved, or invalid school registration data', function (): void {
    School::factory()->create(['slug' => 'taken-school']);

    $this->post('/register-school', [
        'school_name' => 'Admin School',
        'school_slug' => 'admin',
        'timezone' => 'Invalid/Zone',
        'name' => 'Jane Doe',
        'email' => 'not-an-email',
        'password' => 'short',
        'password_confirmation' => 'mismatch',
    ])->assertSessionHasErrors(['school_slug', 'timezone', 'email', 'password']);

    $this->post('/register-school', [
        'school_name' => 'Duplicate Slug School',
        'school_slug' => 'taken-school',
        'timezone' => 'UTC',
        'name' => 'Jane Doe',
        'email' => 'jane@example.com',
        'password' => 'StrongPass123!',
        'password_confirmation' => 'StrongPass123!',
    ])->assertSessionHasErrors(['school_slug']);
});

it('returns 404 for school registration on a tenant subdomain', function (): void {
    config(['app.domain' => 'classpilot.test']);
    School::factory()->create(['slug' => 'lincoln']);

    $this->get('http://lincoln.classpilot.test/register-school')
        ->assertNotFound();
});
