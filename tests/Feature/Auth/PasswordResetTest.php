<?php

use App\Models\School;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

it('renders the forgot password screen', function (): void {
    $this->get('/forgot-password')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('auth/ForgotPassword'));
});

it('sends a password reset link without revealing whether the email exists', function (): void {
    Notification::fake();

    $school = School::factory()->create();
    $user = User::factory()->forSchool($school)->teacher()->create(['email' => 'teacher@school.test']);

    $this->post('/forgot-password', ['email' => 'teacher@school.test'])
        ->assertRedirect()
        ->assertSessionHas('status');

    Notification::assertSentTo($user, ResetPassword::class);

    $this->post('/forgot-password', ['email' => 'nobody@school.test'])
        ->assertRedirect()
        ->assertSessionHas('status');
});

it('renders the reset password screen with token and email', function (): void {
    $this->get('/reset-password/some-token?email=user%40school.test')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/ResetPassword')
            ->where('token', 'some-token')
            ->where('email', 'user@school.test'));
});

it('resets the password with a valid token and rejects an invalid one', function (): void {
    Notification::fake();

    $school = School::factory()->create();
    $user = User::factory()->forSchool($school)->teacher()->create(['email' => 'reset@school.test']);

    $this->post('/forgot-password', ['email' => 'reset@school.test']);

    $token = null;
    Notification::assertSentTo(
        $user,
        ResetPassword::class,
        function (ResetPassword $notification) use (&$token): bool {
            $token = $notification->token;

            return true;
        },
    );

    $this->post('/reset-password', [
        'token' => $token,
        'email' => 'reset@school.test',
        'password' => 'NewStrongPass123!',
        'password_confirmation' => 'NewStrongPass123!',
    ])->assertRedirect('/login');

    expect(password_verify('NewStrongPass123!', $user->fresh()->password))->toBeTrue();

    $this->post('/reset-password', [
        'token' => 'bogus-token',
        'email' => 'reset@school.test',
        'password' => 'AnotherPass123!',
        'password_confirmation' => 'AnotherPass123!',
    ])->assertSessionHasErrors('email');
});
