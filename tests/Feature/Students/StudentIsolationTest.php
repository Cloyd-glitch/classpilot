<?php

use App\Enums\GuardianRelationship;
use App\Enums\StudentStatus;
use App\Models\Enrollment;
use App\Models\Guardian;
use App\Models\GuardianStudent;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use App\Services\TenantContext;

it('fails closed on student, guardian, and enrollment models outside tenant context', function (): void {
    $school = School::factory()->create();
    $enrollment = Enrollment::factory()->forSchool($school)->create();
    $guardian = Guardian::factory()->forSchool($school)->create();

    app(TenantContext::class)->runForSchool($school, function () use ($school, $enrollment, $guardian): void {
        $enrollment->student->guardians()->attach($guardian->id, [
            'school_id' => $school->id,
            'relationship' => GuardianRelationship::Guardian->value,
            'is_primary' => true,
        ]);
    });

    app(TenantContext::class)->clear();

    expect(Student::query()->count())->toBe(0)
        ->and(Guardian::query()->count())->toBe(0)
        ->and(GuardianStudent::query()->count())->toBe(0)
        ->and(Enrollment::query()->count())->toBe(0);

    app(TenantContext::class)->runForSchool($school, function (): void {
        expect(Student::query()->count())->toBe(1)
            ->and(Guardian::query()->count())->toBe(1)
            ->and(GuardianStudent::query()->count())->toBe(1)
            ->and(Enrollment::query()->count())->toBe(1);
    });
});

it('blocks cross-school access on all student, guardian, and enrollment endpoints with 404', function (): void {
    $schoolA = School::factory()->create();
    $schoolB = School::factory()->create();

    $adminA = User::factory()->forSchool($schoolA)->schoolAdmin()->create();
    $classA = SchoolClass::factory()->forSchool($schoolA)->create();

    $classB = SchoolClass::factory()->forSchool($schoolB)->create();
    $enrollmentB = Enrollment::factory()->forClass($classB)->create();
    $guardianB = Guardian::factory()->forSchool($schoolB)->create();

    $studentB = app(TenantContext::class)->runForSchool($schoolB, function () use ($schoolB, $enrollmentB, $guardianB): Student {
        $studentB = $enrollmentB->student;
        $studentB->guardians()->attach($guardianB->id, [
            'school_id' => $schoolB->id,
            'relationship' => GuardianRelationship::Guardian->value,
            'is_primary' => true,
        ]);

        return $studentB;
    });

    $this->actingAs($adminA)->get("/students/{$studentB->id}")->assertNotFound();
    $this->actingAs($adminA)->patch("/students/{$studentB->id}", [
        'student_number' => 'HACKED',
        'first_name' => 'Cross',
        'last_name' => 'Tenant',
        'status' => StudentStatus::Active->value,
    ])->assertNotFound();
    $this->actingAs($adminA)->delete("/students/{$studentB->id}")->assertNotFound();

    $this->actingAs($adminA)->post("/students/{$studentB->id}/guardians", [
        'first_name' => 'Cross',
        'last_name' => 'Guardian',
        'relationship' => GuardianRelationship::Guardian->value,
    ])->assertNotFound();
    $this->actingAs($adminA)->delete("/students/{$studentB->id}/guardians/{$guardianB->id}")->assertNotFound();

    $this->actingAs($adminA)->post("/classes/{$classB->id}/enrollments", [
        'student_id' => $studentB->id,
    ])->assertNotFound();
    $this->actingAs($adminA)->post("/classes/{$classB->id}/enrollments/sync-section")->assertNotFound();
    $this->actingAs($adminA)->patch("/classes/{$classB->id}/enrollments/{$enrollmentB->id}/drop")->assertNotFound();
    $this->actingAs($adminA)->patch("/classes/{$classA->id}/enrollments/{$enrollmentB->id}/drop")->assertNotFound();

    expect($adminA->can('view', $studentB))->toBeFalse()
        ->and($adminA->can('update', $studentB))->toBeFalse()
        ->and($adminA->can('delete', $studentB))->toBeFalse()
        ->and($adminA->can('update', $enrollmentB))->toBeFalse()
        ->and($adminA->can('create', [Enrollment::class, $classB]))->toBeFalse();
});

it('rejects forging cross-school sections or students in student and enrollment requests', function (): void {
    $schoolA = School::factory()->create();
    $schoolB = School::factory()->create();

    $adminA = User::factory()->forSchool($schoolA)->schoolAdmin()->create();
    $classA = SchoolClass::factory()->forSchool($schoolA)->create();
    $sectionB = Section::factory()->forSchool($schoolB)->create();
    $studentB = Student::factory()->forSchool($schoolB)->create();

    $this->actingAs($adminA)->post('/students', [
        'student_number' => 'STU-999',
        'first_name' => 'Valid',
        'last_name' => 'Name',
        'section_id' => $sectionB->id,
    ])->assertSessionHasErrors('section_id');

    $this->actingAs($adminA)->post("/classes/{$classA->id}/enrollments", [
        'student_id' => $studentB->id,
    ])->assertSessionHasErrors('student_id');
});
