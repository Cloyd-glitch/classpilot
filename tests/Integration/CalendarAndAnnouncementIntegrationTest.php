<?php

use App\Enums\AnnouncementAudience;
use App\Enums\EventCategory;
use App\Enums\GuardianRelationship;
use App\Enums\RecurrenceFrequency;
use App\Models\Announcement;
use App\Models\Enrollment;
use App\Models\EventReminderDispatch;
use App\Models\Guardian;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\SchoolEvent;
use App\Models\Student;
use App\Models\User;
use App\Notifications\AnnouncementPublishedNotification;
use App\Notifications\EventReminderNotification;
use App\Services\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Redis;

it('processes announcement and calendar reminder emails end-to-end through the real redis queue worker', function (): void {
    Notification::fake();

    $school = School::factory()->create(['timezone' => 'UTC']);
    $admin = User::factory()->forSchool($school)->schoolAdmin()->create(['email' => 'admin@comm-redis.test']);
    $teacher = User::factory()->forSchool($school)->teacher()->create(['email' => 'teacher@comm-redis.test']);
    $class = SchoolClass::factory()->forSchool($school)->create(['teacher_id' => $teacher->id]);
    $student = Student::factory()->forSchool($school)->create(['email' => 'student@comm-redis.test']);
    $guardian = Guardian::factory()->forSchool($school)->create(['email' => 'guardian@comm-redis.test']);

    $student->guardians()->attach($guardian->id, [
        'school_id' => $school->id,
        'relationship' => GuardianRelationship::Mother->value,
        'is_primary' => true,
    ]);
    Enrollment::factory()->forClass($class)->create(['student_id' => $student->id]);

    $previousQueue = config('queue.default');
    config(['queue.default' => 'redis']);
    Redis::connection()->del('queues:default');

    try {
        // 1) Publish announcement with queued email
        $this->actingAs($admin)
            ->post('/announcements', [
                'title' => 'Redis Announcement Notice',
                'body' => 'Testing queued email delivery over Redis.',
                'audience' => AnnouncementAudience::AllSchool->value,
                'is_pinned' => '1',
                'send_email' => '1',
            ])
            ->assertRedirect('/announcements');

        expect(Queue::connection('redis')->size('default'))->toBeGreaterThanOrEqual(1);

        Artisan::call('queue:work', [
            'connection' => 'redis',
            '--stop-when-empty' => true,
            '--tries' => 1,
        ]);

        Notification::assertSentOnDemandTimes(AnnouncementPublishedNotification::class, 4);

        app(TenantContext::class)->runForSchool($school, function (): void {
            $announcement = Announcement::query()->where('title', 'Redis Announcement Notice')->firstOrFail();
            expect($announcement->email_dispatched_at)->not->toBeNull();
            expect($announcement->email_recipients_count)->toBe(4);
        });

        // 2) Queue calendar event reminders via Artisan command and execute via Redis queue worker
        $soonStart = CarbonImmutable::now('UTC')->addMinutes(30);
        app(TenantContext::class)->runForSchool($school, fn () => SchoolEvent::factory()->forClass($class)->create([
            'title' => 'Redis Reminder Exam',
            'starts_at' => $soonStart,
            'ends_at' => $soonStart->addHour(),
            'send_reminder_email' => true,
            'reminder_minutes_before' => 60,
        ]));

        $this->artisan('classpilot:send-event-reminders')->assertSuccessful();
        expect(Queue::connection('redis')->size('default'))->toBeGreaterThanOrEqual(1);

        Artisan::call('queue:work', [
            'connection' => 'redis',
            '--stop-when-empty' => true,
            '--tries' => 1,
        ]);

        // Class reminder goes to teacher + student + guardian = 3 recipients
        Notification::assertSentOnDemandTimes(EventReminderNotification::class, 3);

        app(TenantContext::class)->runForSchool($school, function (): void {
            expect(EventReminderDispatch::query()->count())->toBe(1);
        });
    } finally {
        Redis::connection()->del('queues:default');
        config(['queue.default' => $previousQueue]);
    }
});

it('surfaces upcoming recurring events and role-scoped announcements on the member dashboard', function (): void {
    $school = School::factory()->create(['timezone' => 'UTC']);
    $admin = User::factory()->forSchool($school)->schoolAdmin()->create();
    $teacher = User::factory()->forSchool($school)->teacher()->create();
    $enrolledClass = SchoolClass::factory()->forSchool($school)->create(['teacher_id' => $teacher->id]);
    $otherClass = SchoolClass::factory()->forSchool($school)->create(['teacher_id' => $teacher->id]);

    $studentUser = User::factory()->forSchool($school)->student()->create();
    $student = Student::factory()->forSchool($school)->create(['user_id' => $studentUser->id]);
    Enrollment::factory()->forClass($enrolledClass)->create(['student_id' => $student->id]);

    $tomorrow = CarbonImmutable::now('UTC')->addDay()->setTime(10, 0);

    app(TenantContext::class)->runForSchool($school, function () use ($admin, $enrolledClass, $otherClass, $tomorrow): void {
        SchoolEvent::factory()->create([
            'school_id' => $admin->school_id,
            'created_by_user_id' => $admin->id,
            'title' => 'Weekly Wellness Check-in',
            'category' => EventCategory::SchoolEvent,
            'starts_at' => $tomorrow,
            'ends_at' => $tomorrow->addMinutes(30),
            'recurrence_frequency' => RecurrenceFrequency::Weekly,
            'recurrence_interval' => 1,
            'recurrence_count' => 4,
        ]);

        Announcement::factory()->pinned()->create([
            'school_id' => $admin->school_id,
            'author_user_id' => $admin->id,
            'title' => 'School Welcome Pinned',
        ]);

        Announcement::factory()->forClass($enrolledClass)->create([
            'title' => 'Enrolled Math Update',
        ]);

        Announcement::factory()->forClass($otherClass)->create([
            'title' => 'Hidden Other Class Update',
        ]);
    });

    $this->actingAs($studentUser)
        ->get('/dashboard')
        ->assertOk()
        ->assertSee('Weekly Wellness Check-in')
        ->assertSee('School Welcome Pinned')
        ->assertSee('Enrolled Math Update')
        ->assertDontSee('Hidden Other Class Update');
});
