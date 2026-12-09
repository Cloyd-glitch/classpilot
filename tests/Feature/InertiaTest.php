<?php

use App\Models\School;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('renders the inertia scaffold page with shared props', function (): void {
    $school = School::factory()->create();
    $user = User::factory()->forSchool($school)->teacher()->create();

    $this->actingAs($user)
        ->get('/inertia-check')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('InertiaCheck')
            ->where('auth.user.id', $user->id)
            ->where('auth.user.role', $user->role->value)
            ->where('school.id', $school->id)
            ->has('flash'));
});

it('redirects guests away from the inertia scaffold page', function (): void {
    $this->get('/inertia-check')->assertRedirect('/login');
});
