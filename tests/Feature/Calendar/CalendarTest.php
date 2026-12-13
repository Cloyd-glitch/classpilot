<?php

use App\Enums\EventCategory;
use App\Enums\GuardianRelationship;
use App\Enums\RecurrenceFrequency;
use App\Jobs\DispatchUpcomingEventRemindersJob;
use App\Models\AuditLog;
use App\Models\Enrollment;
use App\Models\EventReminderDispatch;
use App\Models\Guardian;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\SchoolEvent;
use App\Models\Student;
use App\Models\User;
use App\Notifications\EventReminderNotification;
use App\Services\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

it('allows school admin to create recurring events, filter by category, and soft-delete with audit logging', function (): void {
    $school = School::factory()->create(['timezone' => 'UTC']);
    $admin = User::factory()->forSchool($school)->schoolAdmin()->create();

    $monthStart = CarbonImmutable::parse('2026-10-05 09:00:00', 'UTC');

    $this->actingAs($admin)
        ->post('/calendar/events', [
            'title' => 'Weekly Staff Briefing',
            'location' => 'Library',
            'category' => EventCategory::Meeting->value,
            'starts_at' => $monthStart->format('Y-m-d\TH:i'),
            'ends_at' => $monthStart->addHour()->format('Y-m-d\TH:i'),
            'recurrence_frequency' => RecurrenceFrequency::Weekly->value,
            'recurrence_interval' => 1,
            'recurrence_count' => 3,
        ])
        ->assertRedirect('/calendar?month=2026-10');

    $this->actingAs($admin)
        ->get('/calendar?month=2026-10&category='.EventCategory::Meeting->value)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('calendar/Index')
            ->where('month', '2026-10')
            ->where('selectedCategory', EventCategory::Meeting->value)
            ->has('monthOccurrences', 3))
        ->assertSee('Weekly Staff Briefing')
        ->assertSee('Oct 5, 2026')
        ->assertSee('Oct 12, 2026')
        ->assertSee('Oct 19, 2026');

    $event = app(TenantContext::class)->runForSchool($school, fn () => SchoolEvent::query()->firstOrFail());

    $this->actingAs($admin)
        ->delete("/calendar/events/{$event->id}")
        ->assertRedirect();

    app(TenantContext::class)->runForSchool($school, function () use ($event): void {
        expect(SchoolEvent::query()->count())->toBe(0);
        expect(SchoolEvent::withTrashed()->find($event->id))->not->toBeNull();
        expect(
            AuditLog::query()
                ->where('auditable_type', SchoolEvent::class)
                ->where('auditable_id', $event->id)
                ->where('event', 'deleted')
                ->exists(),
        )->toBeTrue();
    });
});

it('restricts teachers to scheduling events for classes they teach or sections they advise', function (): void {
    $school = School::factory()->create(['timezone' => 'UTC']);
    $teacherA = User::factory()->forSchool($school)->teacher()->create();
    $teacherB = User::factory()->forSchool($school)->teacher()->create();
    $classA = SchoolClass::factory()->forSchool($school)->create(['teacher_id' => $teacherA->id]);
    $classB = SchoolClass::factory()->forSchool($school)->create(['teacher_id' => $teacherB->id]);

    $this->actingAs($teacherA)
        ->post('/calendar/events', [
            'title' => 'All School Assembly Unauthorized',
            'category' => EventCategory::SchoolEvent->value,
            'starts_at' => '2026-10-10T09:00',
            'ends_at' => '2026-10-10T10:00',
            'recurrence_frequency' => RecurrenceFrequency::None->value,
        ])
        ->assertSessionHasErrors('school_class_id');

    $this->actingAs($teacherA)
        ->post('/calendar/events', [
            'title' => 'Another Teacher Exam Unauthorized',
            'category' => EventCategory::Exam->value,
            'school_class_id' => $classB->id,
            'starts_at' => '2026-10-10T09:00',
            'ends_at' => '2026-10-10T10:00',
            'recurrence_frequency' => RecurrenceFrequency::None->value,
        ])
        ->assertSessionHasErrors('school_class_id');

    $this->actingAs($teacherA)
        ->post('/calendar/events', [
            'title' => 'Class A Lab Practical',
            'category' => EventCategory::Exam->value,
            'school_class_id' => $classA->id,
            'starts_at' => '2026-10-10T09:00',
            'ends_at' => '2026-10-10T10:00',
            'recurrence_frequency' => RecurrenceFrequency::None->value,
        ])
        ->assertRedirect('/calendar?month=2026-10');

    app(TenantContext::class)->runForSchool($school, function (): void {
        expect(SchoolEvent::query()->where('title', 'Class A Lab Practical')->exists())->toBeTrue();
    });
});

it('allows students and parents to view only school-wide and linked class events read-only', function (): void {
    $school = School::factory()->create(['timezone' => 'UTC']);
    $admin = User::factory()->forSchool($school)->schoolAdmin()->create();
    $classA = SchoolClass::factory()->forSchool($school)->create();
    $classB = SchoolClass::factory()->forSchool($school)->create();

    $studentUser = User::factory()->forSchool($school)->student()->create();
    $student = Student::factory()->forSchool($school)->create(['user_id' => $studentUser->id]);
    Enrollment::factory()->forClass($classA)->create(['student_id' => $student->id]);

    $parentUser = User::factory()->forSchool($school)->parent()->create();
    $guardian = Guardian::factory()->forSchool($school)->create(['user_id' => $parentUser->id]);
    $student->guardians()->attach($guardian->id, [
        'school_id' => $school->id,
        'relationship' => GuardianRelationship::Mother->value,
        'is_primary' => true,
    ]);

    app(TenantContext::class)->runForSchool($school, function () use ($admin, $classA, $classB): void {
        SchoolEvent::factory()->create([
            'school_id' => $admin->school_id,
            'created_by_user_id' => $admin->id,
            'title' => 'All School Open House',
            'starts_at' => '2026-10-12 09:00:00',
            'ends_at' => '2026-10-12 11:00:00',
        ]);

        SchoolEvent::factory()->forClass($classA)->create([
            'title' => 'Class A Quiz Day',
            'starts_at' => '2026-10-14 09:00:00',
            'ends_at' => '2026-10-14 10:00:00',
        ]);

        SchoolEvent::factory()->forClass($classB)->create([
            'title' => 'Class B Secret Seminar',
            'starts_at' => '2026-10-15 09:00:00',
            'ends_at' => '2026-10-15 10:00:00',
        ]);
    });

    $this->actingAs($studentUser)
        ->get('/calendar?month=2026-10')
        ->assertOk()
        ->assertSee('All School Open House')
        ->assertSee('Class A Quiz Day')
        ->assertDontSee('Class B Secret Seminar');

    $this->actingAs($parentUser)
        ->get('/calendar?month=2026-10')
        ->assertOk()
        ->assertSee('All School Open House')
        ->assertSee('Class A Quiz Day')
        ->assertDontSee('Class B Secret Seminar');

    $this->actingAs($studentUser)
        ->post('/calendar/events', [
            'title' => 'Student Attempt',
            'category' => EventCategory::SchoolEvent->value,
            'starts_at' => '2026-10-20T09:00',
            'ends_at' => '2026-10-20T10:00',
            'recurrence_frequency' => RecurrenceFrequency::None->value,
        ])
        ->assertForbidden();
});

it('dispatches upcoming event reminders idempotently once per occurrence', function (): void {
    Notification::fake();

    $school = School::factory()->create(['timezone' => 'UTC']);
    $teacher = User::factory()->forSchool($school)->teacher()->create(['email' => 'teacher@events.test']);
    $class = SchoolClass::factory()->forSchool($school)->create(['teacher_id' => $teacher->id]);
    $student = Student::factory()->forSchool($school)->create(['email' => 'student@events.test']);
    $guardian = Guardian::factory()->forSchool($school)->create(['email' => 'parent@events.test']);

    $student->guardians()->attach($guardian->id, [
        'school_id' => $school->id,
        'relationship' => GuardianRelationship::Father->value,
        'is_primary' => true,
    ]);
    Enrollment::factory()->forClass($class)->create(['student_id' => $student->id]);

    $event = app(TenantContext::class)->runForSchool($school, fn () => SchoolEvent::factory()->forClass($class)->create([
        'title' => 'Midterm Physics',
        'starts_at' => '2026-10-22 10:30:00',
        'ends_at' => '2026-10-22 12:00:00',
        'send_reminder_email' => true,
        'reminder_minutes_before' => 60,
    ]));

    $referenceIso = '2026-10-22T09:45:00Z';

    app()->call([new DispatchUpcomingEventRemindersJob($school->id, $referenceIso), 'handle']);

    Notification::assertSentOnDemandTimes(EventReminderNotification::class, 3);

    app(TenantContext::class)->runForSchool($school, function () use ($event): void {
        expect(EventReminderDispatch::query()->where('school_event_id', $event->id)->count())->toBe(1);
    });

    app()->call([new DispatchUpcomingEventRemindersJob($school->id, $referenceIso), 'handle']);

    Notification::assertSentOnDemandTimes(EventReminderNotification::class, 3);
});
