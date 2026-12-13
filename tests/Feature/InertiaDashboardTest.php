<?php

use App\Models\School;
use App\Models\SchoolClass;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('renders the dashboard as an inertia page with real data', function (): void {
    $school = School::factory()->create();
    $teacher = User::factory()->forSchool($school)->teacher()->create();
    SchoolClass::factory()->forSchool($school)->create(['teacher_id' => $teacher->id]);

    $this->actingAs($teacher)
        ->get('/dashboard')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard/Dashboard')
            ->where('dashboard.roleLabel', $teacher->role->label())
            ->where('dashboard.schoolName', $school->name)
            ->where('dashboard.canViewPortal', false)
            ->has('dashboard.events')
            ->has('dashboard.announcements')
            ->has('nav'));
});

it('shares role-based navigation items', function (): void {
    $school = School::factory()->create();
    $admin = User::factory()->forSchool($school)->schoolAdmin()->create();

    $this->actingAs($admin)
        ->get('/dashboard')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('nav', fn ($nav) => collect($nav)->contains('label', 'Team & Invitations')));
});

it('forces a full page load when an inertia visit targets a blade route', function (): void {
    $school = School::factory()->create();
    $teacher = User::factory()->forSchool($school)->teacher()->create();

    $manifest = public_path('build/manifest.json');
    $version = is_file($manifest) ? (string) hash_file('xxh128', $manifest) : '';

    $response = $this->actingAs($teacher)
        ->withHeaders([
            'X-Inertia' => 'true',
            'X-Inertia-Version' => $version,
        ])
        ->get('/students/imports/template.csv');

    $response->assertStatus(409);
    expect($response->headers->get('X-Inertia-Location'))
        ->toBe(url('/students/imports/template.csv'));
});

it('serves inertia pages normally for inertia requests', function (): void {
    $school = School::factory()->create();
    $teacher = User::factory()->forSchool($school)->teacher()->create();

    $manifest = public_path('build/manifest.json');
    $version = is_file($manifest) ? (string) hash_file('xxh128', $manifest) : '';

    $this->actingAs($teacher)
        ->withHeaders([
            'X-Inertia' => 'true',
            'X-Inertia-Version' => $version,
        ])
        ->get('/dashboard')
        ->assertOk()
        ->assertHeader('X-Inertia', 'true');
});

it('renders the error page for missing routes', function (): void {
    $this->get('/definitely-not-a-real-page')
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Error')
            ->where('status', 404));
});

it('renders the error page for forbidden pages', function (): void {
    $school = School::factory()->create();
    $teacher = User::factory()->forSchool($school)->teacher()->create();
    $schoolClass = SchoolClass::factory()->forSchool($school)->create();

    $this->actingAs($teacher)
        ->get("/classes/{$schoolClass->id}/gradebook")
        ->assertForbidden()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Error')
            ->where('status', 403));
});
