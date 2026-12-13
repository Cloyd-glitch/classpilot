<?php

use App\Enums\AttendanceStatus;
use App\Enums\EventCategory;
use App\Enums\GuardianRelationship;
use App\Models\Announcement;
use App\Models\Assessment;
use App\Models\AssessmentCategory;
use App\Models\Enrollment;
use App\Models\Guardian;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\SchoolEvent;
use App\Models\Student;
use App\Models\User;
use App\Services\TenantContext;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

it('propagates livewire attendance, published gradebook scores, announcements, and events to student and parent portals', function (): void {
    $school = School::factory()->create(['timezone' => 'UTC']);
    $admin = User::factory()->forSchool($school)->schoolAdmin()->create();
    $teacher = User::factory()->forSchool($school)->teacher()->create();
    $schoolClass = SchoolClass::factory()->forSchool($school)->create(['teacher_id' => $teacher->id]);

    $studentUser = User::factory()->forSchool($school)->student()->create();
    $student = Student::factory()->forSchool($school)->create([
        'user_id' => $studentUser->id,
        'first_name' => 'Elena',
        'last_name' => 'Reyes',
    ]);

    $parentUser = User::factory()->forSchool($school)->parent()->create();
    $guardian = Guardian::factory()->forSchool($school)->create([
        'user_id' => $parentUser->id,
        'first_name' => 'Carlos',
        'last_name' => 'Reyes',
    ]);
    $student->guardians()->attach($guardian->id, [
        'school_id' => $school->id,
        'relationship' => GuardianRelationship::Father->value,
        'is_primary' => true,
    ]);
    Enrollment::factory()->forClass($schoolClass)->create(['student_id' => $student->id]);

    $this->actingAs($teacher)
        ->post("/classes/{$schoolClass->id}/attendance", [
            'recorded_date' => '2026-10-20',
            'entries' => [
                $student->id => ['status' => AttendanceStatus::Present->value, 'remarks' => 'Attended lab'],
            ],
        ])
        ->assertRedirect();

    $gradebookUrl = "/classes/{$schoolClass->id}/gradebook";

    $this->actingAs($teacher)
        ->post("{$gradebookUrl}/categories", ['name' => 'Projects', 'weight' => '100', 'drop_lowest' => '0'])
        ->assertSessionHasNoErrors();

    $category = app(TenantContext::class)->runForSchool(
        $school,
        fn () => AssessmentCategory::query()->where('name', 'Projects')->firstOrFail(),
    );

    $this->actingAs($teacher)
        ->post("{$gradebookUrl}/assessments", [
            'title' => 'Science Model',
            'assessment_category_id' => $category->id,
            'max_points' => '50',
        ])
        ->assertSessionHasNoErrors();

    $assessments = app(TenantContext::class)->runForSchool(
        $school,
        fn () => Assessment::query()->where('school_class_id', $schoolClass->id)->get()->keyBy('title'),
    );

    // Add a second unpublished draft assessment that must stay hidden from the portals
    $draft = app(TenantContext::class)->runForSchool(
        $school,
        fn () => Assessment::factory()->forCategory($category)->create([
            'school_id' => $school->id,
            'title' => 'Unpublished Pop Test',
            'max_points' => 50,
            'is_published' => false,
        ]),
    );

    $this->actingAs($teacher)
        ->post("{$gradebookUrl}/scores", [
            'score_matrix' => [
                $assessments['Science Model']->id => [$student->id => ['points_earned' => '46', 'is_excused' => false]],
                $draft->id => [$student->id => ['points_earned' => '10', 'is_excused' => false]],
            ],
        ])
        ->assertSessionHasNoErrors();

    app(TenantContext::class)->runForSchool($school, function () use ($admin, $schoolClass): void {
        Announcement::factory()->forClass($schoolClass)->create([
            'school_id' => $schoolClass->school_id,
            'author_user_id' => $admin->id,
            'title' => 'Science Project Showcase',
        ]);

        $soon = CarbonImmutable::now('UTC')->addDays(2)->setTime(10, 0);
        SchoolEvent::factory()->forClass($schoolClass)->create([
            'school_id' => $schoolClass->school_id,
            'created_by_user_id' => $admin->id,
            'title' => 'Science Showcase Presentation',
            'category' => EventCategory::SchoolEvent,
            'starts_at' => $soon,
            'ends_at' => $soon->addHour(),
        ]);
    });

    // Only published Science Model (46/50 = 92.00%, A-) should count in portal
    $this->actingAs($studentUser)
        ->get('/portal')
        ->assertOk()
        ->assertSee('Elena Reyes')
        ->assertSee('Carlos Reyes')
        ->assertSee('Science Model')
        ->assertSee('92.00%')
        ->assertSee('A-')
        ->assertSee('Attended lab')
        ->assertDontSee('Unpublished Pop Test');

    $this->actingAs($parentUser)
        ->get('/portal')
        ->assertOk()
        ->assertSee('Elena Reyes')
        ->assertSee('92.00%')
        ->assertDontSee('Unpublished Pop Test');

    $this->actingAs($parentUser)
        ->get('/dashboard')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('dashboard.portal.studentName', 'Elena Reyes')
            ->where('dashboard.announcements.0.title', 'Science Project Showcase')
            ->where('dashboard.events.0.title', 'Science Showcase Presentation'));
});
