<?php

use App\Models\School;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;

it('redirects unverified users to the verification notice', function (): void {
    $school = School::factory()->create();
    $user = User::factory()->forSchool($school)->unverified()->create();

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertRedirect('/email/verify');
});

it('renders the verification notice for signed-in unverified users', function (): void {
    $school = School::factory()->create();
    $user = User::factory()->forSchool($school)->unverified()->create();

    $this->actingAs($user)
        ->get('/email/verify')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('auth/VerifyEmail'));
});

it('verifies the email via the signed link and grants dashboard access', function (): void {
    $school = School::factory()->create();
    $user = User::factory()->forSchool($school)->unverified()->create();

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1($user->email)],
    );

    $this->actingAs($user)
        ->get($verificationUrl)
        ->assertRedirect('/dashboard');

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();

    $this->actingAs($user)->get('/dashboard')->assertOk();
});

it('rejects an unsigned or tampered verification link', function (): void {
    $school = School::factory()->create();
    $user = User::factory()->forSchool($school)->unverified()->create();

    $this->actingAs($user)
        ->get("/email/verify/{$user->id}/".sha1($user->email))
        ->assertForbidden();

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

it('lets unverified users resend the verification email', function (): void {
    Notification::fake();

    $school = School::factory()->create();
    $user = User::factory()->forSchool($school)->unverified()->create();

    $this->actingAs($user)
        ->post('/email/verification-notification')
        ->assertRedirect();

    Notification::assertSentTo($user, VerifyEmail::class);
});

it('does not resend verification email to already verified users', function (): void {
    Notification::fake();

    $school = School::factory()->create();
    $user = User::factory()->forSchool($school)->create();

    $this->actingAs($user)
        ->post('/email/verification-notification')
        ->assertRedirect('/dashboard');

    Notification::assertNothingSentTo($user);
});
