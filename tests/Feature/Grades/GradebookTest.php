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

it('allows an assigned teacher to configure categories, add assessments, save scores, and compute term grades with audit logs', function (): void {
    $school = School::factory()->create();
    $teacher = User::factory()->forSchool($school)->teacher()->create();
    $schoolClass = SchoolClass::factory()->forSchool($school)->create(['teacher_id' => $teacher->id]);
    $student = Student::factory()->forSchool($school)->create(['first_name' => 'Grace', 'last_name' => 'Hopper']);
    Enrollment::factory()->forClass($schoolClass)->create(['student_id' => $student->id]);

    $gradebookUrl = "/classes/{$schoolClass->id}/gradebook";

    $this->actingAs($teacher)
        ->get($gradebookUrl)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('grades/Index')
            ->where('schoolClass.id', $schoolClass->id)
            ->has('students', 1));

    $this->actingAs($teacher)
        ->post("{$gradebookUrl}/categories", ['name' => 'Quizzes', 'weight' => '40', 'drop_lowest' => '0'])
        ->assertSessionHasNoErrors();

    $this->actingAs($teacher)
        ->post("{$gradebookUrl}/categories", ['name' => 'Exams', 'weight' => '60', 'drop_lowest' => '0'])
        ->assertSessionHasNoErrors();

    // Weight > 100% is rejected
    $this->actingAs($teacher)
        ->post("{$gradebookUrl}/categories", ['name' => 'Extra', 'weight' => '10', 'drop_lowest' => '0'])
        ->assertSessionHasErrors('weight');

    [$quizCategory, $examCategory] = app(TenantContext::class)->runForSchool($school, fn (): array => [
        AssessmentCategory::query()->where('name', 'Quizzes')->firstOrFail(),
        AssessmentCategory::query()->where('name', 'Exams')->firstOrFail(),
    ]);

    $this->actingAs($teacher)
        ->post("{$gradebookUrl}/assessments", [
            'title' => 'Quiz 1',
            'assessment_category_id' => $quizCategory->id,
            'max_points' => '50',
        ])
        ->assertSessionHasNoErrors();

    $this->actingAs($teacher)
        ->post("{$gradebookUrl}/assessments", [
            'title' => 'Midterm',
            'assessment_category_id' => $examCategory->id,
            'max_points' => '100',
        ])
        ->assertSessionHasNoErrors();

    [$quiz, $exam] = app(TenantContext::class)->runForSchool($school, fn (): array => [
        Assessment::query()->where('title', 'Quiz 1')->firstOrFail(),
        Assessment::query()->where('title', 'Midterm')->firstOrFail(),
    ]);

    $this->actingAs($teacher)
        ->post("{$gradebookUrl}/scores", [
            'score_matrix' => [
                $quiz->id => [$student->id => ['points_earned' => '45', 'is_excused' => false]],
                $exam->id => [$student->id => ['points_earned' => '90', 'is_excused' => false]],
            ],
        ])
        ->assertSessionHasNoErrors();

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
    $this->actingAs($teacher)
        ->post("{$gradebookUrl}/formula", [
            'computation_mode' => GradeComputationMode::TotalPoints->value,
            'missing_score_policy' => MissingScorePolicy::Exclude->value,
            'round_precision' => 2,
        ])
        ->assertSessionHasNoErrors();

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
