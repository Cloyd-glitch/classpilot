<?php

use App\Enums\AnnouncementAudience;
use App\Enums\GuardianRelationship;
use App\Jobs\SendAnnouncementEmailJob;
use App\Models\Announcement;
use App\Models\AuditLog;
use App\Models\Enrollment;
use App\Models\Guardian;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Notifications\AnnouncementPublishedNotification;
use App\Services\TenantContext;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;

it('publishes announcements, queues deduplicated email alerts, toggles pins, and soft-deletes with audit log', function (): void {
    Queue::fake();
    Notification::fake();

    $school = School::factory()->create();
    $admin = User::factory()->forSchool($school)->schoolAdmin()->create(['email' => 'admin@lincoln-test.com']);
    $teacher = User::factory()->forSchool($school)->teacher()->create(['email' => 'teacher@lincoln-test.com']);
    $studentUser = User::factory()->forSchool($school)->student()->create(['email' => 'alex@lincoln-test.com']);
    $student = Student::factory()->forSchool($school)->create([
        'user_id' => $studentUser->id,
        'email' => 'ALEX@lincoln-test.com', // intentionally uppercase duplicate to verify deduplication
    ]);
    $guardian = Guardian::factory()->forSchool($school)->create(['email' => 'parent@lincoln-test.com']);
    $student->guardians()->attach($guardian->id, [
        'school_id' => $school->id,
        'relationship' => GuardianRelationship::Mother->value,
        'is_primary' => true,
    ]);

    $this->actingAs($admin)
        ->post('/announcements', [
            'title' => 'Campus Open Day',
            'body' => 'Join us this Friday at 9 AM in the main auditorium.',
            'audience' => AnnouncementAudience::AllSchool->value,
            'is_pinned' => '1',
            'send_email' => '1',
        ])
        ->assertRedirect('/announcements');

    $announcement = app(TenantContext::class)->runForSchool($school, fn () => Announcement::query()->firstOrFail());

    expect($announcement->is_pinned)->toBeTrue();
    Queue::assertPushed(SendAnnouncementEmailJob::class, static fn (SendAnnouncementEmailJob $job): bool => $job->announcementId === $announcement->id);

    app()->call([new SendAnnouncementEmailJob($announcement->id, $school->id), 'handle']);

    // Expect 4 unique emails: admin, teacher, alex (deduped), parent
    Notification::assertSentOnDemandTimes(AnnouncementPublishedNotification::class, 4);

    app(TenantContext::class)->runForSchool($school, function () use ($announcement): void {
        $fresh = $announcement->fresh();
        expect($fresh?->email_dispatched_at)->not->toBeNull();
        expect($fresh?->email_recipients_count)->toBe(4);
    });

    // Idempotent second run does not resend
    app()->call([new SendAnnouncementEmailJob($announcement->id, $school->id), 'handle']);
    Notification::assertSentOnDemandTimes(AnnouncementPublishedNotification::class, 4);

    $this->actingAs($admin)
        ->patch("/announcements/{$announcement->id}/pin")
        ->assertRedirect();

    expect($announcement->fresh()?->is_pinned)->toBeFalse();

    $this->actingAs($admin)
        ->delete("/announcements/{$announcement->id}")
        ->assertRedirect();

    app(TenantContext::class)->runForSchool($school, function (): void {
        expect(Announcement::query()->count())->toBe(0);
        expect(AuditLog::query()->where('auditable_type', Announcement::class)->where('event', 'deleted')->exists())->toBeTrue();
    });
});

it('filters announcement visibility by role, class enrollment, and staff-only scope', function (): void {
    $school = School::factory()->create();
    $admin = User::factory()->forSchool($school)->schoolAdmin()->create();
    $teacherA = User::factory()->forSchool($school)->teacher()->create();
    $teacherB = User::factory()->forSchool($school)->teacher()->create();
    $classA = SchoolClass::factory()->forSchool($school)->create(['teacher_id' => $teacherA->id]);
    $classB = SchoolClass::factory()->forSchool($school)->create(['teacher_id' => $teacherB->id]);

    $studentUser = User::factory()->forSchool($school)->student()->create();
    $student = Student::factory()->forSchool($school)->create(['user_id' => $studentUser->id]);
    Enrollment::factory()->forClass($classA)->create(['student_id' => $student->id]);

    $parentUser = User::factory()->forSchool($school)->parent()->create();
    $guardian = Guardian::factory()->forSchool($school)->create(['user_id' => $parentUser->id]);
    $student->guardians()->attach($guardian->id, [
        'school_id' => $school->id,
        'relationship' => GuardianRelationship::Guardian->value,
        'is_primary' => true,
    ]);

    app(TenantContext::class)->runForSchool($school, function () use ($admin, $classA, $classB): void {
        Announcement::factory()->staffOnly()->create([
            'school_id' => $admin->school_id,
            'author_user_id' => $admin->id,
            'title' => 'Faculty Grading Deadline',
        ]);

        Announcement::factory()->forClass($classA)->create([
            'title' => 'Class A Homework Note',
        ]);

        Announcement::factory()->forClass($classB)->create([
            'title' => 'Class B Lab Fee Note',
        ]);
    });

    $this->actingAs($teacherA)
        ->get('/announcements')
        ->assertOk()
        ->assertSee('Faculty Grading Deadline')
        ->assertSee('Class A Homework Note')
        ->assertDontSee('Class B Lab Fee Note');

    $this->actingAs($studentUser)
        ->get('/announcements')
        ->assertOk()
        ->assertDontSee('Faculty Grading Deadline')
        ->assertSee('Class A Homework Note')
        ->assertDontSee('Class B Lab Fee Note');

    $this->actingAs($parentUser)
        ->get('/announcements')
        ->assertOk()
        ->assertDontSee('Faculty Grading Deadline')
        ->assertSee('Class A Homework Note')
        ->assertDontSee('Class B Lab Fee Note');
});

it('prevents teachers from broadcasting school-wide and blocks students or parents from publishing', function (): void {
    $school = School::factory()->create();
    $teacher = User::factory()->forSchool($school)->teacher()->create();
    $class = SchoolClass::factory()->forSchool($school)->create(['teacher_id' => $teacher->id]);
    $studentUser = User::factory()->forSchool($school)->student()->create();
    $parentUser = User::factory()->forSchool($school)->parent()->create();

    $this->actingAs($teacher)
        ->post('/announcements', [
            'title' => 'Teacher Global Attempt',
            'body' => 'Should be rejected.',
            'audience' => AnnouncementAudience::AllSchool->value,
        ])
        ->assertSessionHasErrors('audience');

    $this->actingAs($teacher)
        ->post('/announcements', [
            'title' => 'Class Reminder',
            'body' => 'Bring calculators tomorrow.',
            'audience' => AnnouncementAudience::SchoolClass->value,
            'school_class_id' => $class->id,
        ])
        ->assertRedirect('/announcements');

    $this->actingAs($studentUser)
        ->post('/announcements', [
            'title' => 'Student Attempt',
            'body' => 'Blocked.',
            'audience' => AnnouncementAudience::AllSchool->value,
        ])
        ->assertForbidden();

    $this->actingAs($parentUser)
        ->post('/announcements', [
            'title' => 'Parent Attempt',
            'body' => 'Blocked.',
            'audience' => AnnouncementAudience::AllSchool->value,
        ])
        ->assertForbidden();
});
