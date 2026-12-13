<?php

use App\Enums\AttendanceStatus;
use App\Enums\GuardianRelationship;
use App\Models\Assessment;
use App\Models\AssessmentCategory;
use App\Models\AssessmentScore;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\Enrollment;
use App\Models\Guardian;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Services\TenantContext;
use Inertia\Testing\AssertableInertia as Assert;

it('shows student portal with attendance log and only published assessments', function (): void {
    $school = School::factory()->create();
    $teacher = User::factory()->forSchool($school)->teacher()->create();
    $schoolClass = SchoolClass::factory()->forSchool($school)->create(['teacher_id' => $teacher->id]);

    $studentUser = User::factory()->forSchool($school)->student()->create(['name' => 'Alex Portal']);
    $student = Student::factory()->forSchool($school)->create([
        'user_id' => $studentUser->id,
        'first_name' => 'Alex',
        'last_name' => 'Portal',
    ]);
    Enrollment::factory()->forClass($schoolClass)->create(['student_id' => $student->id]);

    app(TenantContext::class)->runForSchool($school, function () use ($school, $teacher, $schoolClass, $student): void {
        $session = AttendanceSession::factory()->forClass($schoolClass)->create([
            'school_id' => $school->id,
            'recorded_by_user_id' => $teacher->id,
            'recorded_date' => '2026-10-12',
        ]);

        AttendanceRecord::factory()->create([
            'school_id' => $school->id,
            'attendance_session_id' => $session->id,
            'school_class_id' => $schoolClass->id,
            'student_id' => $student->id,
            'status' => AttendanceStatus::Present,
            'remarks' => 'On time',
        ]);

        $category = AssessmentCategory::factory()->forClass($schoolClass)->create([
            'school_id' => $school->id,
            'name' => 'Quizzes',
            'weight' => 100,
        ]);

        $published = Assessment::factory()->forCategory($category)->create([
            'school_id' => $school->id,
            'title' => 'Published Quiz 1',
            'max_points' => 100,
            'is_published' => true,
        ]);

        $draft = Assessment::factory()->forCategory($category)->create([
            'school_id' => $school->id,
            'title' => 'Secret Draft Exam',
            'max_points' => 100,
            'is_published' => false,
        ]);

        $excused = Assessment::factory()->forCategory($category)->create([
            'school_id' => $school->id,
            'title' => 'Excused Pop Quiz',
            'max_points' => 20,
            'is_published' => true,
        ]);

        AssessmentScore::factory()->create([
            'school_id' => $school->id,
            'assessment_id' => $published->id,
            'student_id' => $student->id,
            'points_earned' => 92,
            'is_excused' => false,
            'remarks' => 'Great work',
        ]);

        AssessmentScore::factory()->create([
            'school_id' => $school->id,
            'assessment_id' => $draft->id,
            'student_id' => $student->id,
            'points_earned' => 10,
            'is_excused' => false,
        ]);

        AssessmentScore::factory()->create([
            'school_id' => $school->id,
            'assessment_id' => $excused->id,
            'student_id' => $student->id,
            'points_earned' => null,
            'is_excused' => true,
        ]);
    });

    $this->actingAs($studentUser)
        ->get('/dashboard')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('dashboard.canViewPortal', true)
            ->where('dashboard.portal.attendanceRate', 100));

    $this->actingAs($studentUser)
        ->get('/portal')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('portal/Index')
            ->where('isParent', false))
        ->assertSee('Published Quiz 1')
        ->assertSee('92.00%')
        ->assertSee('Great work')
        ->assertSee('Excused Pop Quiz')
        ->assertSee('On time')
        ->assertDontSee('Secret Draft Exam');
});

it('lets parents switch seamlessly between multiple linked children in the family portal', function (): void {
    $school = School::factory()->create();
    $parentUser = User::factory()->forSchool($school)->parent()->create();
    $guardian = Guardian::factory()->forSchool($school)->create([
        'user_id' => $parentUser->id,
        'first_name' => 'Jordan',
        'last_name' => 'Parent',
    ]);

    $class = SchoolClass::factory()->forSchool($school)->create();
    $childOne = Student::factory()->forSchool($school)->create(['first_name' => 'Maya', 'last_name' => 'Alpha']);
    $childTwo = Student::factory()->forSchool($school)->create(['first_name' => 'Noah', 'last_name' => 'Beta']);

    $childOne->guardians()->attach($guardian->id, [
        'school_id' => $school->id,
        'relationship' => GuardianRelationship::Mother->value,
        'is_primary' => true,
    ]);
    $childTwo->guardians()->attach($guardian->id, [
        'school_id' => $school->id,
        'relationship' => GuardianRelationship::Mother->value,
        'is_primary' => true,
    ]);

    Enrollment::factory()->forClass($class)->create(['student_id' => $childOne->id]);
    Enrollment::factory()->forClass($class)->create(['student_id' => $childTwo->id]);

    $this->actingAs($parentUser)
        ->get('/portal')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('portal/Index')
            ->where('isParent', true)
            ->has('students', 2))
        ->assertSee('Maya Alpha')
        ->assertSee('Noah Beta');

    $this->actingAs($parentUser)
        ->get("/portal?student_id={$childTwo->id}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('selectedStudent.fullName', 'Noah Beta'))
        ->assertSee('Noah Beta')
        ->assertSee($childTwo->student_number);
});

it('renders a graceful empty state when a student or parent user has no linked student record yet', function (): void {
    $school = School::factory()->create();
    $unlinkedParent = User::factory()->forSchool($school)->parent()->create();

    $this->actingAs($unlinkedParent)
        ->get('/portal')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('portal/Index')
            ->where('portalData', null)
            ->where('selectedStudent', null));
});

it('keeps student and parent accounts strictly read-only and reserves portal routes for them', function (): void {
    $school = School::factory()->create();
    $admin = User::factory()->forSchool($school)->schoolAdmin()->create();
    $teacher = User::factory()->forSchool($school)->teacher()->create();
    $studentUser = User::factory()->forSchool($school)->student()->create();
    $parentUser = User::factory()->forSchool($school)->parent()->create();

    $this->actingAs($admin)->get('/portal')->assertForbidden();
    $this->actingAs($teacher)->get('/portal')->assertForbidden();

    $this->actingAs($studentUser)->get('/students')->assertForbidden();
    $this->actingAs($studentUser)->get('/classes')->assertForbidden();
    $this->actingAs($studentUser)->get('/audit-logs')->assertForbidden();

    $this->actingAs($parentUser)->get('/students')->assertForbidden();
    $this->actingAs($parentUser)->get('/academics')->assertForbidden();
    $this->actingAs($parentUser)->get('/settings/school')->assertForbidden();
});
