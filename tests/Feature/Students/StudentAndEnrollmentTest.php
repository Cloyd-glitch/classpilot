<?php

use App\Enums\EnrollmentStatus;
use App\Enums\GuardianRelationship;
use App\Enums\StudentStatus;
use App\Models\Enrollment;
use App\Models\Guardian;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use App\Services\TenantContext;
use Inertia\Testing\AssertableInertia as Assert;

it('allows a school admin to create, update, link guardians, and archive students', function (): void {
    $school = School::factory()->create();
    $admin = User::factory()->forSchool($school)->schoolAdmin()->create();
    $section = Section::factory()->forSchool($school)->create(['name' => 'Section Gold']);

    $studentUser = User::factory()->forSchool($school)->student()->create(['email' => 'maya@school.edu']);
    $parentUser = User::factory()->forSchool($school)->parent()->create(['email' => 'elena@family.test']);

    $this->actingAs($admin)->post('/students', [
        'student_number' => 'stu-2026-01',
        'first_name' => 'Maya',
        'last_name' => 'Lin',
        'email' => 'maya@school.edu',
        'section_id' => $section->id,
        'guardian_first_name' => 'Elena',
        'guardian_last_name' => 'Lin',
        'guardian_email' => 'elena@family.test',
        'guardian_phone' => '555-1234',
        'guardian_relationship' => GuardianRelationship::Mother->value,
    ])->assertRedirect();

    $student = app(TenantContext::class)->runForSchool($school, function () use ($studentUser, $parentUser): Student {
        $student = Student::query()->with('guardians')->where('student_number', 'STU-2026-01')->firstOrFail();

        expect($student->user_id)->toBe($studentUser->id)
            ->and($student->guardians)->toHaveCount(1)
            ->and($student->guardians->first()->user_id)->toBe($parentUser->id);

        return $student;
    });

    // Update student
    $this->actingAs($admin)->patch("/students/{$student->id}", [
        'student_number' => 'STU-2026-01',
        'first_name' => 'Maya',
        'last_name' => 'Lin-Updated',
        'email' => 'maya@school.edu',
        'section_id' => $section->id,
        'status' => StudentStatus::Active->value,
    ])->assertRedirect("/students/{$student->id}");

    expect($student->fresh()->last_name)->toBe('Lin-Updated');

    // Attach second guardian and unlink first
    $this->actingAs($admin)->post("/students/{$student->id}/guardians", [
        'first_name' => 'David',
        'last_name' => 'Lin',
        'email' => 'david@family.test',
        'relationship' => GuardianRelationship::Father->value,
        'is_primary' => false,
    ])->assertRedirect("/students/{$student->id}");

    app(TenantContext::class)->runForSchool($school, function () use ($student): void {
        expect($student->fresh()->guardians)->toHaveCount(2);
    });

    $firstGuardian = app(TenantContext::class)->runForSchool($school, fn () => Guardian::query()->where('email', 'elena@family.test')->firstOrFail());

    $this->actingAs($admin)->delete("/students/{$student->id}/guardians/{$firstGuardian->id}")
        ->assertRedirect("/students/{$student->id}");

    app(TenantContext::class)->runForSchool($school, function () use ($student): void {
        expect($student->fresh()->guardians)->toHaveCount(1);
    });

    // Archive student
    $this->actingAs($admin)->delete("/students/{$student->id}")
        ->assertRedirect('/students');

    expect($student->fresh()->trashed())->toBeTrue();
});

it('allows enrolling individual students, syncing section rosters, and dropping enrollments', function (): void {
    $school = School::factory()->create();
    $admin = User::factory()->forSchool($school)->schoolAdmin()->create();
    $schoolClass = SchoolClass::factory()->forSchool($school)->create();

    $activeSectionStudent1 = Student::factory()->forSchool($school)->create([
        'section_id' => $schoolClass->section_id,
        'status' => StudentStatus::Active,
    ]);
    $activeSectionStudent2 = Student::factory()->forSchool($school)->create([
        'section_id' => $schoolClass->section_id,
        'status' => StudentStatus::Active,
    ]);
    $inactiveSectionStudent = Student::factory()->forSchool($school)->inactive()->create([
        'section_id' => $schoolClass->section_id,
    ]);
    $otherStudent = Student::factory()->forSchool($school)->create([
        'status' => StudentStatus::Active,
    ]);

    // Bulk sync active students from section
    $this->actingAs($admin)
        ->post("/classes/{$schoolClass->id}/enrollments/sync-section")
        ->assertRedirect("/classes/{$schoolClass->id}");

    app(TenantContext::class)->runForSchool($school, function () use ($schoolClass, $activeSectionStudent1, $activeSectionStudent2, $inactiveSectionStudent): void {
        $enrolledIds = Enrollment::query()
            ->where('school_class_id', $schoolClass->id)
            ->where('status', EnrollmentStatus::Enrolled)
            ->pluck('student_id')
            ->all();

        expect($enrolledIds)->toContain($activeSectionStudent1->id, $activeSectionStudent2->id)
            ->not->toContain($inactiveSectionStudent->id);
    });

    // Individual enroll
    $this->actingAs($admin)
        ->post("/classes/{$schoolClass->id}/enrollments", [
            'student_id' => $otherStudent->id,
        ])
        ->assertRedirect("/classes/{$schoolClass->id}");

    $enrollment = app(TenantContext::class)->runForSchool($school, function () use ($schoolClass, $otherStudent): Enrollment {
        return Enrollment::query()
            ->where('school_class_id', $schoolClass->id)
            ->where('student_id', $otherStudent->id)
            ->firstOrFail();
    });

    // Drop enrollment
    $this->actingAs($admin)
        ->patch("/classes/{$schoolClass->id}/enrollments/{$enrollment->id}/drop")
        ->assertRedirect("/classes/{$schoolClass->id}");

    expect($enrollment->fresh()->status)->toBe(EnrollmentStatus::Dropped)
        ->and($enrollment->fresh()->dropped_at)->not->toBeNull();
});

it('limits teachers to viewing students enrolled in their assigned classes', function (): void {
    $school = School::factory()->create();
    $teacherA = User::factory()->forSchool($school)->teacher()->create();
    $teacherB = User::factory()->forSchool($school)->teacher()->create();

    $classA = SchoolClass::factory()->forSchool($school)->create(['teacher_id' => $teacherA->id]);
    $classB = SchoolClass::factory()->forSchool($school)->create(['teacher_id' => $teacherB->id]);

    $studentInClassA = Student::factory()->forSchool($school)->create(['first_name' => 'Alice', 'last_name' => 'Enrolled']);
    $studentInClassB = Student::factory()->forSchool($school)->create(['first_name' => 'Bob', 'last_name' => 'OtherClass']);

    Enrollment::factory()->forClass($classA)->create(['student_id' => $studentInClassA->id]);
    Enrollment::factory()->forClass($classB)->create(['student_id' => $studentInClassB->id]);

    $this->actingAs($teacherA)
        ->get('/students')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('students/Index')
            ->has('students', 1)
            ->where('students.0.name', 'Enrolled, Alice'));

    $this->actingAs($teacherA)
        ->get("/students/{$studentInClassA->id}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('students/Show')
            ->where('student.fullName', 'Alice Enrolled'));
    $this->actingAs($teacherA)->get("/students/{$studentInClassB->id}")->assertForbidden();

    // Teachers cannot create/edit/archive students or enroll/drop
    $this->actingAs($teacherA)->post('/students', [
        'student_number' => 'NOPE-1',
        'first_name' => 'No',
        'last_name' => 'Access',
    ])->assertForbidden();
    $this->actingAs($teacherA)->post("/classes/{$classA->id}/enrollments/sync-section")->assertForbidden();
});

it('enforces student and guardian visibility boundaries in policies', function (): void {
    $school = School::factory()->create();
    $studentUser = User::factory()->forSchool($school)->student()->create();
    $parentUser = User::factory()->forSchool($school)->parent()->create();

    $ownStudent = Student::factory()->forSchool($school)->create(['user_id' => $studentUser->id]);
    $otherStudent = Student::factory()->forSchool($school)->create();

    $guardian = Guardian::factory()->forSchool($school)->create(['user_id' => $parentUser->id]);
    $ownStudent->guardians()->attach($guardian->id, [
        'school_id' => $school->id,
        'relationship' => GuardianRelationship::Mother->value,
        'is_primary' => true,
    ]);

    expect($studentUser->can('view', $ownStudent))->toBeTrue()
        ->and($studentUser->can('view', $otherStudent))->toBeFalse()
        ->and($parentUser->can('view', $ownStudent))->toBeTrue()
        ->and($parentUser->can('view', $otherStudent))->toBeFalse();

    $this->actingAs($studentUser)->get('/students')->assertForbidden();
    $this->actingAs($parentUser)->get('/students')->assertForbidden();
});
