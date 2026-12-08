<?php

use App\Actions\Grades\SaveAssessmentScoresAction;
use App\Models\Assessment;
use App\Models\AssessmentCategory;
use App\Models\AssessmentScore;
use App\Models\Enrollment;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\TermGradeFormula;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

it('fails closed on gradebook models outside tenant context', function (): void {
    $school = School::factory()->create();
    $score = AssessmentScore::factory()->create(['school_id' => $school->id]);
    TermGradeFormula::factory()->create(['school_id' => $school->id]);

    app(TenantContext::class)->clear();

    expect(TermGradeFormula::query()->count())->toBe(0)
        ->and(AssessmentCategory::query()->count())->toBe(0)
        ->and(Assessment::query()->count())->toBe(0)
        ->and(AssessmentScore::query()->count())->toBe(0);

    app(TenantContext::class)->runForSchool($school, function () use ($score): void {
        expect(TermGradeFormula::query()->count())->toBe(1)
            ->and(AssessmentCategory::query()->count())->toBe(1)
            ->and(Assessment::query()->count())->toBe(1)
            ->and(AssessmentScore::query()->whereKey($score->id)->count())->toBe(1);
    });
});

it('forbids unassigned teachers, students, and parents from accessing another teachers gradebook', function (): void {
    $school = School::factory()->create();
    $assignedTeacher = User::factory()->forSchool($school)->teacher()->create();
    $otherTeacher = User::factory()->forSchool($school)->teacher()->create();
    $studentUser = User::factory()->forSchool($school)->student()->create();
    $parentUser = User::factory()->forSchool($school)->parent()->create();

    $schoolClass = SchoolClass::factory()->forSchool($school)->create(['teacher_id' => $assignedTeacher->id]);

    foreach ([$otherTeacher, $studentUser, $parentUser] as $unauthorized) {
        $this->actingAs($unauthorized)
            ->get("/classes/{$schoolClass->id}/gradebook")
            ->assertForbidden();

        Livewire::actingAs($unauthorized)
            ->test('grades.gradebook-grid', ['schoolClass' => $schoolClass])
            ->assertForbidden();
    }
});

it('isolates gradebook endpoints, category/assessment actions, and score payloads across schools', function (): void {
    $schoolA = School::factory()->create();
    $schoolB = School::factory()->create();

    $adminA = User::factory()->forSchool($schoolA)->schoolAdmin()->create();
    $teacherA = User::factory()->forSchool($schoolA)->teacher()->create();
    $classA = SchoolClass::factory()->forSchool($schoolA)->create(['teacher_id' => $teacherA->id]);
    $assessmentA = Assessment::factory()->forClass($classA)->create();
    $studentA = Student::factory()->forSchool($schoolA)->create();
    Enrollment::factory()->forClass($classA)->create(['student_id' => $studentA->id]);

    $teacherB = User::factory()->forSchool($schoolB)->teacher()->create();
    $classB = SchoolClass::factory()->forSchool($schoolB)->create(['teacher_id' => $teacherB->id]);
    $assessmentB = Assessment::factory()->forClass($classB)->create();
    $studentB = Student::factory()->forSchool($schoolB)->create();

    // School A cannot access School B's gradebook
    $this->actingAs($adminA)->get("/classes/{$classB->id}/gradebook")->assertNotFound();
    $this->actingAs($teacherA)->get("/classes/{$classB->id}/gradebook")->assertNotFound();

    // Direct policies return false across schools
    expect($adminA->can('manage', $assessmentB))->toBeFalse()
        ->and($teacherA->can('manageGradebook', $classB))->toBeFalse();

    // Cross-school student_id or assessment_id cannot be forged into SaveAssessmentScoresAction
    app(TenantContext::class)->runForSchool($schoolA, function () use ($classA, $teacherA, $assessmentA, $assessmentB, $studentA, $studentB): void {
        $action = app(SaveAssessmentScoresAction::class);

        expect(fn () => $action->execute($classA, $teacherA, [
            $assessmentA->id => [$studentB->id => ['points_earned' => 95]],
        ]))->toThrow(ValidationException::class);

        expect(fn () => $action->execute($classA, $teacherA, [
            $assessmentB->id => [$studentA->id => ['points_earned' => 95]],
        ]))->toThrow(ValidationException::class);
    });
});
