<?php

use App\Actions\Attendance\RecordClassAttendanceAction;
use App\Enums\AttendanceStatus;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\AuditLog;
use App\Models\Enrollment;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

it('fails closed on attendance sessions, records, and audit logs outside tenant context', function (): void {
    $school = School::factory()->create();
    $record = AttendanceRecord::factory()->create(['school_id' => $school->id]);

    app(TenantContext::class)->clear();

    expect(AttendanceSession::query()->count())->toBe(0)
        ->and(AttendanceRecord::query()->count())->toBe(0)
        ->and(AuditLog::query()->count())->toBe(0);

    app(TenantContext::class)->runForSchool($school, function () use ($record): void {
        expect(AttendanceSession::query()->count())->toBe(1)
            ->and(AttendanceRecord::query()->count())->toBe(1)
            ->and(AuditLog::query()->where('auditable_id', $record->id)->count())->toBeGreaterThanOrEqual(1);
    });
});

it('forbids unassigned teachers, students, and parents from viewing or recording class attendance', function (): void {
    $school = School::factory()->create();
    $assignedTeacher = User::factory()->forSchool($school)->teacher()->create();
    $otherTeacher = User::factory()->forSchool($school)->teacher()->create();
    $studentUser = User::factory()->forSchool($school)->student()->create();
    $parentUser = User::factory()->forSchool($school)->parent()->create();

    $schoolClass = SchoolClass::factory()->forSchool($school)->create(['teacher_id' => $assignedTeacher->id]);

    foreach ([$otherTeacher, $studentUser, $parentUser] as $unauthorized) {
        $this->actingAs($unauthorized)
            ->get("/classes/{$schoolClass->id}/attendance")
            ->assertForbidden();

        $this->actingAs($unauthorized)
            ->post("/classes/{$schoolClass->id}/attendance", [
                'recorded_date' => '2026-10-12',
                'entries' => [],
            ])
            ->assertForbidden();
    }
});

it('isolates attendance routes, student ids, and audit logs across schools', function (): void {
    $schoolA = School::factory()->create();
    $schoolB = School::factory()->create();

    $adminA = User::factory()->forSchool($schoolA)->schoolAdmin()->create();
    $teacherA = User::factory()->forSchool($schoolA)->teacher()->create();
    $classA = SchoolClass::factory()->forSchool($schoolA)->create(['teacher_id' => $teacherA->id]);

    $teacherB = User::factory()->forSchool($schoolB)->teacher()->create();
    $classB = SchoolClass::factory()->forSchool($schoolB)->create(['teacher_id' => $teacherB->id]);
    $studentB = Student::factory()->forSchool($schoolB)->create();
    Enrollment::factory()->forClass($classB)->create(['student_id' => $studentB->id]);

    // School B records audit log entry
    app(TenantContext::class)->runForSchool($schoolB, function () use ($classB, $teacherB, $studentB): void {
        app(RecordClassAttendanceAction::class)->execute($classB, $teacherB, '2026-10-12', [
            $studentB->id => ['status' => AttendanceStatus::Absent],
        ]);
    });

    // School A user gets 404 on School B's class attendance endpoint
    $this->actingAs($adminA)->get("/classes/{$classB->id}/attendance")->assertNotFound();
    $this->actingAs($teacherA)->get("/classes/{$classB->id}/attendance")->assertNotFound();

    // School A admin viewing /audit-logs never sees School B's audit records
    $this->actingAs($adminA)
        ->get('/audit-logs')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('audit-logs/Index')
            ->where('logs.data', []));

    // Cross-school student_id cannot be forged into School A's attendance action
    app(TenantContext::class)->runForSchool($schoolA, function () use ($classA, $teacherA, $studentB): void {
        expect(fn () => app(RecordClassAttendanceAction::class)->execute($classA, $teacherA, '2026-10-12', [
            $studentB->id => ['status' => AttendanceStatus::Present],
        ]))->toThrow(ValidationException::class);
    });
});
