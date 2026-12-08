<?php

use App\Models\Announcement;
use App\Models\School;
use App\Models\User;
use App\Services\Communication\AudienceRecipientResolver;
use App\Services\TenantContext;

it('prevents cross-tenant access to announcements and actions', function (): void {
    $schoolA = School::factory()->create();
    $schoolB = School::factory()->create();

    $adminA = User::factory()->forSchool($schoolA)->schoolAdmin()->create();
    $adminB = User::factory()->forSchool($schoolB)->schoolAdmin()->create();

    $announcementA = app(TenantContext::class)->runForSchool($schoolA, fn () => Announcement::factory()->create([
        'school_id' => $schoolA->id,
        'author_user_id' => $adminA->id,
        'title' => 'Alpha Internal Notice',
    ]));

    $this->actingAs($adminB)
        ->get('/announcements')
        ->assertOk()
        ->assertDontSee('Alpha Internal Notice');

    $this->actingAs($adminB)
        ->patch("/announcements/{$announcementA->id}/pin")
        ->assertNotFound();

    $this->actingAs($adminB)
        ->post("/announcements/{$announcementA->id}/send-email")
        ->assertNotFound();

    $this->actingAs($adminB)
        ->delete("/announcements/{$announcementA->id}")
        ->assertNotFound();

    expect($adminB->can('view', $announcementA))->toBeFalse();
    expect($adminB->can('update', $announcementA))->toBeFalse();
    expect($adminB->can('delete', $announcementA))->toBeFalse();
});

it('resolves announcement recipients strictly within the owning school', function (): void {
    $schoolA = School::factory()->create();
    $schoolB = School::factory()->create();

    $adminA = User::factory()->forSchool($schoolA)->schoolAdmin()->create(['email' => 'admin@alpha-school.test']);
    User::factory()->forSchool($schoolB)->schoolAdmin()->create(['email' => 'admin@beta-school.test']);

    $announcementA = app(TenantContext::class)->runForSchool($schoolA, fn () => Announcement::factory()->create([
        'school_id' => $schoolA->id,
        'author_user_id' => $adminA->id,
    ]));

    $emails = app(AudienceRecipientResolver::class)->forAnnouncement($announcementA);

    expect($emails)->toBe(['admin@alpha-school.test']);
});
