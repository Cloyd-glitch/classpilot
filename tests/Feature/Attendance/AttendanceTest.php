<?php

use App\Actions\Attendance\RecordClassAttendanceAction;
use App\Enums\AttendanceStatus;
use App\Enums\GuardianRelationship;
use App\Jobs\NotifyGuardiansOfAbsenceJob;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\AuditLog;
use App\Models\Enrollment;
use App\Models\Guardian;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Notifications\StudentAbsenceNotification;
use App\Services\Attendance\AttendanceSummaryService;
use App\Services\TenantContext;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;

it('allows an assigned teacher to quick-mark attendance, logs audit changes, and queues guardian absence notices', function (): void {
    Queue::fake();
    Notification::fake();

    $school = School::factory()->create(['name' => 'Horizon Academy']);
    $admin = User::factory()->forSchool($school)->schoolAdmin()->create();
    $teacher = User::factory()->forSchool($school)->teacher()->create(['name' => 'Mr. Ortiz']);
    $schoolClass = SchoolClass::factory()->forSchool($school)->create(['teacher_id' => $teacher->id]);

    $presentStudent = Student::factory()->forSchool($school)->create(['first_name' => 'Sam', 'last_name' => 'Present']);
    $absentStudent = Student::factory()->forSchool($school)->create(['first_name' => 'Mia', 'last_name' => 'Absent']);

    $guardian = Guardian::factory()->forSchool($school)->create(['email' => 'mia.mom@family.test']);
    $absentStudent->guardians()->attach($guardian->id, [
        'school_id' => $school->id,
        'relationship' => GuardianRelationship::Mother->value,
        'is_primary' => true,
    ]);

    Enrollment::factory()->forClass($schoolClass)->create(['student_id' => $presentStudent->id]);
    Enrollment::factory()->forClass($schoolClass)->create(['student_id' => $absentStudent->id]);

    $this->actingAs($teacher)
        ->get("/classes/{$schoolClass->id}/attendance")
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('attendance/Index')
            ->where('schoolClass.id', $schoolClass->id)
            ->has('students', 2));

    $this->actingAs($teacher)
        ->post("/classes/{$schoolClass->id}/attendance", [
            'recorded_date' => '2026-10-12',
            'notes' => 'Morning check',
            'entries' => [
                $presentStudent->id => ['status' => AttendanceStatus::Present->value, 'remarks' => ''],
                $absentStudent->id => ['status' => AttendanceStatus::Absent->value, 'remarks' => 'Called in sick'],
            ],
        ])
        ->assertRedirect();

    Queue::assertPushed(NotifyGuardiansOfAbsenceJob::class, 1);

    $absentRecord = app(TenantContext::class)->runForSchool($school, function () use ($schoolClass, $presentStudent, $absentStudent): AttendanceRecord {
        $session = AttendanceSession::query()->where('school_class_id', $schoolClass->id)->firstOrFail();

        expect($session->notes)->toBe('Morning check')
            ->and(AttendanceRecord::query()->count())->toBe(2)
            ->and(AuditLog::query()->where('auditable_type', AttendanceRecord::class)->where('event', 'created')->count())->toBe(2);

        $presentRec = AttendanceRecord::query()->where('student_id', $presentStudent->id)->firstOrFail();
        $absentRec = AttendanceRecord::query()->where('student_id', $absentStudent->id)->firstOrFail();

        expect($presentRec->status)->toBe(AttendanceStatus::Present)
            ->and($absentRec->status)->toBe(AttendanceStatus::Absent)
            ->and($absentRec->remarks)->toBe('Called in sick');

        return $absentRec;
    });

    // Execute queued absence job twice to verify idempotency
    app()->call([new NotifyGuardiansOfAbsenceJob($absentRecord->id, $school->id), 'handle']);
    app()->call([new NotifyGuardiansOfAbsenceJob($absentRecord->id, $school->id), 'handle']);

    Notification::assertSentOnDemandTimes(StudentAbsenceNotification::class, 1);
    Notification::assertSentOnDemand(
        StudentAbsenceNotification::class,
        fn (StudentAbsenceNotification $notification, array $channels, AnonymousNotifiable $notifiable): bool => $notifiable->routes['mail'] === 'mia.mom@family.test'
            && $notification->studentName === 'Mia Absent',
    );

    expect($absentRecord->fresh()->notified_at)->not->toBeNull();

    // Updating attendance writes an audit diff log and soft-delete logs deleted
    app(TenantContext::class)->runForSchool($school, function () use ($schoolClass, $teacher, $presentStudent, $absentRecord): void {
        app(RecordClassAttendanceAction::class)->execute($schoolClass, $teacher, '2026-10-12', [
            $presentStudent->id => ['status' => AttendanceStatus::Late->value, 'remarks' => '5 min late'],
        ]);

        $updatedLog = AuditLog::query()
            ->where('auditable_type', AttendanceRecord::class)
            ->where('event', 'updated')
            ->latest('id')
            ->first();

        expect($updatedLog)->not->toBeNull()
            ->and($updatedLog->old_values['status'])->toBe(AttendanceStatus::Present->value)
            ->and($updatedLog->new_values['status'])->toBe(AttendanceStatus::Late->value);

        $absentRecord->delete();

        expect(
            AuditLog::query()
                ->where('auditable_type', AttendanceRecord::class)
                ->where('auditable_id', $absentRecord->id)
                ->where('event', 'deleted')
                ->exists(),
        )->toBeTrue();
    });

    // School admin can inspect /audit-logs; teacher cannot
    $this->actingAs($admin)->get('/audit-logs')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('audit-logs/Index'));
    $this->actingAs($teacher)->get('/audit-logs')->assertForbidden();
});

it('computes accurate attendance summaries while excluding excused absences from the rate denominator', function (): void {
    $school = School::factory()->create();
    $teacher = User::factory()->forSchool($school)->teacher()->create();
    $schoolClass = SchoolClass::factory()->forSchool($school)->create(['teacher_id' => $teacher->id]);
    $student = Student::factory()->forSchool($school)->create();
    Enrollment::factory()->forClass($schoolClass)->create(['student_id' => $student->id]);

    app(TenantContext::class)->runForSchool($school, function () use ($schoolClass, $teacher, $student): void {
        $action = app(RecordClassAttendanceAction::class);

        $action->execute($schoolClass, $teacher, '2026-10-01', [$student->id => ['status' => AttendanceStatus::Present]]);
        $action->execute($schoolClass, $teacher, '2026-10-02', [$student->id => ['status' => AttendanceStatus::Late]]);
        $action->execute($schoolClass, $teacher, '2026-10-03', [$student->id => ['status' => AttendanceStatus::Absent]]);
        $action->execute($schoolClass, $teacher, '2026-10-04', [$student->id => ['status' => AttendanceStatus::Excused]]);

        $summary = app(AttendanceSummaryService::class)->forStudent($student);

        // 2 attended (present + late) out of 3 countable (4 total - 1 excused) = 66.7%
        expect($summary)->toBe([
            'present' => 1,
            'late' => 1,
            'absent' => 1,
            'excused' => 1,
            'total' => 4,
            'rate' => 66.7,
        ]);
    });
});
