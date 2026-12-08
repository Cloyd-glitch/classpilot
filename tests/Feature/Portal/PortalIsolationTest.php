<?php

use App\Enums\GuardianRelationship;
use App\Models\Guardian;
use App\Models\School;
use App\Models\Student;
use App\Models\User;

it('forbids parents and students from viewing unlinked students in the same school via query tampering', function (): void {
    $school = School::factory()->create();

    $parentUser = User::factory()->forSchool($school)->parent()->create();
    $guardian = Guardian::factory()->forSchool($school)->create(['user_id' => $parentUser->id]);
    $ownChild = Student::factory()->forSchool($school)->create(['first_name' => 'Own', 'last_name' => 'Child']);
    $ownChild->guardians()->attach($guardian->id, [
        'school_id' => $school->id,
        'relationship' => GuardianRelationship::Father->value,
        'is_primary' => true,
    ]);

    $otherFamilyChild = Student::factory()->forSchool($school)->create(['first_name' => 'Other', 'last_name' => 'Student']);

    $studentUser = User::factory()->forSchool($school)->student()->create();
    Student::factory()->forSchool($school)->create(['user_id' => $studentUser->id]);

    $this->actingAs($parentUser)
        ->get("/portal?student_id={$otherFamilyChild->id}")
        ->assertForbidden();

    $this->actingAs($studentUser)
        ->get("/portal?student_id={$otherFamilyChild->id}")
        ->assertForbidden();
});

it('isolates student and parent portal queries across tenants', function (): void {
    $schoolA = School::factory()->create();
    $schoolB = School::factory()->create();

    $parentA = User::factory()->forSchool($schoolA)->parent()->create();
    $studentB = Student::factory()->forSchool($schoolB)->create();

    $this->actingAs($parentA)
        ->get("/portal?student_id={$studentB->id}")
        ->assertNotFound();

    expect($parentA->can('view', $studentB))->toBeFalse();
});
