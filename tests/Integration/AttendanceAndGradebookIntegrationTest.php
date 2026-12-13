<?php

use App\Enums\AttendanceStatus;
use App\Enums\GuardianRelationship;
use App\Models\AttendanceRecord;
use App\Models\AuditLog;
use App\Models\Enrollment;
use App\Models\Guardian;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Notifications\StudentAbsenceNotification;
use App\Services\TenantContext;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Redis;
use Inertia\Testing\AssertableInertia as Assert;

it('dispatches absence notifications through the real redis queue worker and persists notified_at', function (): void {
    Notification::fake();

    $school = School::factory()->create(['name' => 'Redis Integration School']);
    $teacher = User::factory()->forSchool($school)->teacher()->create();
    $schoolClass = SchoolClass::factory()->forSchool($school)->create(['teacher_id' => $teacher->id]);
    $student = Student::factory()->forSchool($school)->create(['first_name' => 'Liam', 'last_name' => 'Redis']);
    $guardian = Guardian::factory()->forSchool($school)->create(['email' => 'liam.parent@integration.test']);

    $student->guardians()->attach($guardian->id, [
        'school_id' => $school->id,
        'relationship' => GuardianRelationship::Father->value,
        'is_primary' => true,
    ]);
    Enrollment::factory()->forClass($schoolClass)->create(['student_id' => $student->id]);

    $previousQueue = config('queue.default');
    config(['queue.default' => 'redis']);
    Redis::connection()->del('queues:default');

    try {
        $this->actingAs($teacher)
            ->post("/classes/{$schoolClass->id}/attendance", [
                'recorded_date' => '2026-10-18',
                'entries' => [
                    $student->id => ['status' => AttendanceStatus::Absent->value, 'remarks' => ''],
                ],
            ])
            ->assertRedirect();

        expect(Queue::connection('redis')->size('default'))->toBeGreaterThanOrEqual(1);

        Artisan::call('queue:work', [
            'connection' => 'redis',
            '--stop-when-empty' => true,
            '--tries' => 1,
        ]);

        Notification::assertSentOnDemand(StudentAbsenceNotification::class);

        app(TenantContext::class)->runForSchool($school, function () use ($student): void {
            $record = AttendanceRecord::query()->where('student_id', $student->id)->firstOrFail();
            expect($record->notified_at)->not->toBeNull();
        });
    } finally {
        Redis::connection()->del('queues:default');
        config(['queue.default' => $previousQueue]);
    }
});

it('propagates attendance, gradebook scores, term grades, and audit logs across student detail and admin audit views', function (): void {
    $school = School::factory()->create();
    $admin = User::factory()->forSchool($school)->schoolAdmin()->create();
    $teacher = User::factory()->forSchool($school)->teacher()->create();
    $schoolClass = SchoolClass::factory()->forSchool($school)->create(['teacher_id' => $teacher->id]);
    $student = Student::factory()->forSchool($school)->create(['first_name' => 'Nora', 'last_name' => 'Pipeline']);
    Enrollment::factory()->forClass($schoolClass)->create(['student_id' => $student->id]);

    $this->actingAs($teacher)
        ->post("/classes/{$schoolClass->id}/attendance", [
            'recorded_date' => '2026-10-19',
            'entries' => [
                $student->id => ['status' => AttendanceStatus::Present->value, 'remarks' => ''],
            ],
        ])
        ->assertRedirect();

    $this->actingAs($teacher)
        ->post("/classes/{$schoolClass->id}/attendance", [
            'recorded_date' => '2026-10-20',
            'entries' => [
                $student->id => ['status' => AttendanceStatus::Late->value, 'remarks' => ''],
            ],
        ])
        ->assertRedirect();

    $gradebookUrl = "/classes/{$schoolClass->id}/gradebook";

    $this->actingAs($teacher)
        ->post("{$gradebookUrl}/categories", ['name' => 'Labs', 'weight' => '50', 'drop_lowest' => '0'])
        ->assertSessionHasNoErrors();

    $this->actingAs($teacher)
        ->post("{$gradebookUrl}/categories", ['name' => 'Tests', 'weight' => '50', 'drop_lowest' => '0'])
        ->assertSessionHasNoErrors();

    $categories = app(TenantContext::class)->runForSchool($school, fn () => $schoolClass->assessmentCategories()->get()->keyBy('name'));

    $this->actingAs($teacher)
        ->post("{$gradebookUrl}/assessments", [
            'title' => 'Lab 1',
            'assessment_category_id' => $categories['Labs']->id,
            'max_points' => '20',
        ])
        ->assertSessionHasNoErrors();

    $this->actingAs($teacher)
        ->post("{$gradebookUrl}/assessments", [
            'title' => 'Unit Test',
            'assessment_category_id' => $categories['Tests']->id,
            'max_points' => '100',
        ])
        ->assertSessionHasNoErrors();

    $assessments = app(TenantContext::class)->runForSchool($school, fn () => $schoolClass->assessments()->get()->keyBy('title'));

    $this->actingAs($teacher)
        ->post("{$gradebookUrl}/scores", [
            'score_matrix' => [
                $assessments['Lab 1']->id => [$student->id => ['points_earned' => '19', 'is_excused' => false]],
                $assessments['Unit Test']->id => [$student->id => ['points_earned' => '85', 'is_excused' => false]],
            ],
        ])
        ->assertSessionHasNoErrors();

    // (19/20=95% * 0.5) + (85/100=85% * 0.5) = 90.00% (A-)
    $this->actingAs($admin)
        ->get("/students/{$student->id}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('students/Show')
            ->where('attendanceSummary.rate', 100)
            ->where('enrollments.0.percentage', 90)
            ->where('enrollments.0.letterGrade', 'A-'));

    $this->actingAs($admin)
        ->get('/audit-logs')
        ->assertOk()
        ->assertSee('AttendanceRecord')
        ->assertSee('AssessmentScore');

    app(TenantContext::class)->runForSchool($school, function (): void {
        expect(AuditLog::query()->count())->toBeGreaterThanOrEqual(8);
    });
});
