<?php

use App\Enums\EventCategory;
use App\Jobs\DispatchUpcomingEventRemindersJob;
use App\Models\School;
use App\Models\SchoolEvent;
use App\Models\User;
use App\Notifications\EventReminderNotification;
use App\Services\TenantContext;
use Illuminate\Support\Facades\Notification;

it('blocks cross-tenant viewing, updating, and deleting of calendar events', function (): void {
    $schoolA = School::factory()->create(['name' => 'Alpha High', 'timezone' => 'UTC']);
    $schoolB = School::factory()->create(['name' => 'Beta Prep', 'timezone' => 'UTC']);

    $adminA = User::factory()->forSchool($schoolA)->schoolAdmin()->create();
    $adminB = User::factory()->forSchool($schoolB)->schoolAdmin()->create();

    $eventA = app(TenantContext::class)->runForSchool($schoolA, fn () => SchoolEvent::factory()->create([
        'school_id' => $schoolA->id,
        'created_by_user_id' => $adminA->id,
        'title' => 'Alpha Secret Summit',
        'starts_at' => '2026-10-18 09:00:00',
        'ends_at' => '2026-10-18 10:00:00',
    ]));

    $this->actingAs($adminB)
        ->get('/calendar?month=2026-10')
        ->assertOk()
        ->assertDontSee('Alpha Secret Summit');

    $this->actingAs($adminB)
        ->patch("/calendar/events/{$eventA->id}", [
            'title' => 'Hijacked',
            'category' => EventCategory::SchoolEvent->value,
            'starts_at' => '2026-10-18T09:00',
            'ends_at' => '2026-10-18T10:00',
            'recurrence_frequency' => 'none',
        ])
        ->assertNotFound();

    $this->actingAs($adminB)
        ->delete("/calendar/events/{$eventA->id}")
        ->assertNotFound();

    expect($adminB->can('view', $eventA))->toBeFalse();
    expect($adminB->can('update', $eventA))->toBeFalse();
    expect($adminB->can('delete', $eventA))->toBeFalse();
});

it('scopes scheduled event reminder notifications strictly to the owning school', function (): void {
    Notification::fake();

    $schoolA = School::factory()->create(['timezone' => 'UTC']);
    $schoolB = School::factory()->create(['timezone' => 'UTC']);

    $adminA = User::factory()->forSchool($schoolA)->schoolAdmin()->create(['email' => 'a@alpha.test']);
    User::factory()->forSchool($schoolB)->schoolAdmin()->create(['email' => 'b@beta.test']);

    app(TenantContext::class)->runForSchool($schoolA, fn () => SchoolEvent::factory()->withReminder(60)->create([
        'school_id' => $schoolA->id,
        'created_by_user_id' => $adminA->id,
        'title' => 'Alpha Reminder',
        'starts_at' => '2026-10-25 10:30:00',
        'ends_at' => '2026-10-25 11:30:00',
    ]));

    app()->call([new DispatchUpcomingEventRemindersJob(referenceIso8601: '2026-10-25T09:45:00Z'), 'handle']);

    Notification::assertSentOnDemandTimes(EventReminderNotification::class, 1);
    Notification::assertSentOnDemand(
        EventReminderNotification::class,
        static fn (EventReminderNotification $notification, array $channels, object $notifiable): bool => ($notifiable->routes['mail'] ?? null) === 'a@alpha.test',
    );
});
