<?php

use App\Enums\GradeComputationMode;
use App\Enums\MissingScorePolicy;
use App\Models\Assessment;
use App\Models\AssessmentCategory;
use App\Models\AssessmentScore;
use App\Models\AuditLog;
use App\Models\Enrollment;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\TermGradeFormula;
use App\Models\User;
use App\Services\Grades\TermGradeCalculator;
use App\Services\TenantContext;
use Inertia\Testing\AssertableInertia as Assert;
use Livewire\Livewire;

it('allows an assigned teacher to configure categories, add assessments, save scores, and compute term grades with audit logs', function (): void {
    $school = School::factory()->create();
    $teacher = User::factory()->forSchool($school)->teacher()->create();
    $schoolClass = SchoolClass::factory()->forSchool($school)->create(['teacher_id' => $teacher->id]);
    $student = Student::factory()->forSchool($school)->create(['first_name' => 'Grace', 'last_name' => 'Hopper']);
    Enrollment::factory()->forClass($schoolClass)->create(['student_id' => $student->id]);

    $this->actingAs($teacher)
        ->get("/classes/{$schoolClass->id}/gradebook")
        ->assertOk()
        ->assertSee('Score Entry & Term Grades');

    $component = Livewire::actingAs($teacher)
        ->test('grades.gradebook-grid', ['schoolClass' => $schoolClass])
        ->set('categoryName', 'Quizzes')
        ->set('categoryWeight', '40')
        ->call('addCategory')
        ->assertHasNoErrors()
        ->set('categoryName', 'Exams')
        ->set('categoryWeight', '60')
        ->call('addCategory')
        ->assertHasNoErrors();

    // Weight > 100% is rejected
    $component->set('categoryName', 'Extra')
        ->set('categoryWeight', '10')
        ->call('addCategory')
        ->assertHasErrors('categoryWeight');

    [$quizCategory, $examCategory] = app(TenantContext::class)->runForSchool($school, fn (): array => [
        AssessmentCategory::query()->where('name', 'Quizzes')->firstOrFail(),
        AssessmentCategory::query()->where('name', 'Exams')->firstOrFail(),
    ]);

    $component->set('assessmentTitle', 'Quiz 1')
        ->set('assessmentCategoryId', (string) $quizCategory->id)
        ->set('assessmentMaxPoints', '50')
        ->call('addAssessment')
        ->assertHasNoErrors()
        ->set('assessmentTitle', 'Midterm')
        ->set('assessmentCategoryId', (string) $examCategory->id)
        ->set('assessmentMaxPoints', '100')
        ->call('addAssessment')
        ->assertHasNoErrors();

    [$quiz, $exam] = app(TenantContext::class)->runForSchool($school, fn (): array => [
        Assessment::query()->where('title', 'Quiz 1')->firstOrFail(),
        Assessment::query()->where('title', 'Midterm')->firstOrFail(),
    ]);

    $component->set("scoreMatrix.{$quiz->id}.{$student->id}.points_earned", '45')
        ->set("scoreMatrix.{$exam->id}.{$student->id}.points_earned", '90')
        ->call('saveScores')
        ->assertHasNoErrors();

    // 45/50 (90% * 40%) + 90/100 (90% * 60%) = 90.00% (A-)
    app(TenantContext::class)->runForSchool($school, function () use ($schoolClass, $student, $quiz): void {
        $computed = app(TermGradeCalculator::class)->calculateForStudent($schoolClass, $student);

        expect($computed['percentage'])->toBe(90.0)
            ->and($computed['letter_grade'])->toBe('A-')
            ->and(AuditLog::query()->where('auditable_type', AssessmentScore::class)->where('event', 'created')->count())->toBe(2);

        // Updating score records an audit diff
        $score = AssessmentScore::query()->where('assessment_id', $quiz->id)->firstOrFail();
        $score->update(['points_earned' => 48]);

        $updateLog = AuditLog::query()
            ->where('auditable_type', AssessmentScore::class)
            ->where('auditable_id', $score->id)
            ->where('event', 'updated')
            ->first();

        expect($updateLog)->not->toBeNull()
            ->and((float) $updateLog->old_values['points_earned'])->toBe(45.0)
            ->and((float) $updateLog->new_values['points_earned'])->toBe(48.0);
    });

    // Switch formula override to TotalPoints: (48 + 90) / (50 + 100) = 138 / 150 = 92.00%
    $component->set('computationMode', GradeComputationMode::TotalPoints->value)
        ->call('saveFormula')
        ->assertHasNoErrors();

    app(TenantContext::class)->runForSchool($school, function () use ($schoolClass, $student): void {
        $computed = app(TermGradeCalculator::class)->calculateForStudent($schoolClass, $student);
        expect($computed['percentage'])->toBe(92.0);
    });

    // Student detail page displays computed term grade
    $this->actingAs($teacher)
        ->get("/students/{$student->id}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('students/Show')
            ->where('enrollments.0.percentage', 92)
            ->where('enrollments.0.letterGrade', 'A-'));
});

it('allows school admins to configure the school default grading formula and blocks teachers', function (): void {
    $school = School::factory()->create();
    $admin = User::factory()->forSchool($school)->schoolAdmin()->create();
    $teacher = User::factory()->forSchool($school)->teacher()->create();

    $this->actingAs($teacher)
        ->patch('/settings/school/formula', [
            'name' => 'Unauthorized',
            'computation_mode' => GradeComputationMode::TotalPoints->value,
            'missing_score_policy' => MissingScorePolicy::Zero->value,
            'round_precision' => 1,
        ])
        ->assertForbidden();

    $this->actingAs($admin)
        ->patch('/settings/school/formula', [
            'name' => 'Strict Zero Policy',
            'computation_mode' => GradeComputationMode::TotalPoints->value,
            'missing_score_policy' => MissingScorePolicy::Zero->value,
            'round_precision' => 1,
        ])
        ->assertRedirect('/settings/school');

    app(TenantContext::class)->runForSchool($school, function (): void {
        $formula = TermGradeFormula::query()->whereNull('school_class_id')->firstOrFail();
        expect($formula->name)->toBe('Strict Zero Policy')
            ->and($formula->computation_mode)->toBe(GradeComputationMode::TotalPoints)
            ->and($formula->missing_score_policy)->toBe(MissingScorePolicy::Zero)
            ->and($formula->round_precision)->toBe(1);
    });
});
