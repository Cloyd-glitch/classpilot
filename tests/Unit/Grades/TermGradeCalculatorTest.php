<?php

use App\Enums\GradeComputationMode;
use App\Enums\MissingScorePolicy;
use App\Models\Assessment;
use App\Models\AssessmentCategory;
use App\Models\AssessmentScore;
use App\Models\TermGradeFormula;
use App\Services\Grades\TermGradeCalculator;

it('computes weighted category grades with points-weighting inside each category', function (): void {
    $calculator = new TermGradeCalculator;

    $quizzes = new AssessmentCategory(['name' => 'Quizzes', 'weight' => 40.0, 'drop_lowest' => 0]);
    $quizzes->id = 1;
    $exams = new AssessmentCategory(['name' => 'Exams', 'weight' => 60.0, 'drop_lowest' => 0]);
    $exams->id = 2;

    // Quizzes: 18/20 and 27/30 => 45/50 = 90.00%
    $q1 = new Assessment(['assessment_category_id' => 1, 'max_points' => 20]);
    $q1->id = 10;
    $q2 = new Assessment(['assessment_category_id' => 1, 'max_points' => 30]);
    $q2->id = 11;

    // Exams: 80/100 = 80.00%
    $e1 = new Assessment(['assessment_category_id' => 2, 'max_points' => 100]);
    $e1->id = 20;

    $scores = collect([
        10 => new AssessmentScore(['assessment_id' => 10, 'points_earned' => 18, 'is_excused' => false]),
        11 => new AssessmentScore(['assessment_id' => 11, 'points_earned' => 27, 'is_excused' => false]),
        20 => new AssessmentScore(['assessment_id' => 20, 'points_earned' => 80, 'is_excused' => false]),
    ]);

    $formula = new TermGradeFormula([
        'computation_mode' => GradeComputationMode::WeightedCategories,
        'missing_score_policy' => MissingScorePolicy::Exclude,
        'round_precision' => 2,
        'letter_scale' => TermGradeFormula::DEFAULT_LETTER_SCALE,
    ]);

    $result = $calculator->computeFromPreparedData(
        categories: collect([$quizzes, $exams]),
        assessmentsByCategory: collect([1 => collect([$q1, $q2]), 2 => collect([$e1])]),
        studentScores: $scores,
        formula: $formula,
    );

    // 90% * 0.40 + 80% * 0.60 = 36 + 48 = 84.00% (B)
    expect($result['percentage'])->toBe(84.0)
        ->and($result['letter_grade'])->toBe('B')
        ->and($result['categories'][1]['percentage'])->toBe(90.0)
        ->and($result['categories'][2]['percentage'])->toBe(80.0);
});

it('rescales active category weights mid-term when missing scores are excluded and handles missing-as-zero with excused exclusion', function (): void {
    $calculator = new TermGradeCalculator;

    $homework = new AssessmentCategory(['name' => 'Homework', 'weight' => 30.0, 'drop_lowest' => 0]);
    $homework->id = 1;
    $exams = new AssessmentCategory(['name' => 'Exams', 'weight' => 70.0, 'drop_lowest' => 0]);
    $exams->id = 2;

    $hw1 = new Assessment(['assessment_category_id' => 1, 'max_points' => 50]);
    $hw1->id = 10;
    $hw2 = new Assessment(['assessment_category_id' => 1, 'max_points' => 50]);
    $hw2->id = 11;
    $exam1 = new Assessment(['assessment_category_id' => 2, 'max_points' => 100]);
    $exam1->id = 20;

    // hw1 = 45/50 (90%), hw2 = excused, exam1 = ungraded (null)
    $scores = collect([
        10 => new AssessmentScore(['assessment_id' => 10, 'points_earned' => 45, 'is_excused' => false]),
        11 => new AssessmentScore(['assessment_id' => 11, 'points_earned' => null, 'is_excused' => true]),
    ]);

    $excludeFormula = new TermGradeFormula([
        'computation_mode' => GradeComputationMode::WeightedCategories,
        'missing_score_policy' => MissingScorePolicy::Exclude,
        'round_precision' => 2,
        'letter_scale' => TermGradeFormula::DEFAULT_LETTER_SCALE,
    ]);

    $midTerm = $calculator->computeFromPreparedData(
        categories: collect([$homework, $exams]),
        assessmentsByCategory: collect([1 => collect([$hw1, $hw2]), 2 => collect([$exam1])]),
        studentScores: $scores,
        formula: $excludeFormula,
    );

    // Only Homework (30%) has graded work -> rescaled to 90.0% (A-)
    expect($midTerm['percentage'])->toBe(90.0)
        ->and($midTerm['letter_grade'])->toBe('A-')
        ->and($midTerm['categories'][2]['percentage'])->toBeNull();

    // With MissingScorePolicy::Zero, ungraded exam1 counts as 0/100 while excused hw2 stays excluded!
    $zeroFormula = new TermGradeFormula([
        'computation_mode' => GradeComputationMode::WeightedCategories,
        'missing_score_policy' => MissingScorePolicy::Zero,
        'round_precision' => 2,
        'letter_scale' => TermGradeFormula::DEFAULT_LETTER_SCALE,
    ]);

    $withZeros = $calculator->computeFromPreparedData(
        categories: collect([$homework, $exams]),
        assessmentsByCategory: collect([1 => collect([$hw1, $hw2]), 2 => collect([$exam1])]),
        studentScores: $scores,
        formula: $zeroFormula,
    );

    // 90% * 0.30 + 0% * 0.70 = 27.00% (F)
    expect($withZeros['percentage'])->toBe(27.0)
        ->and($withZeros['letter_grade'])->toBe('F');
});

it('supports drop-lowest inside categories and total points computation mode', function (): void {
    $calculator = new TermGradeCalculator;

    $quizzes = new AssessmentCategory(['name' => 'Quizzes', 'weight' => 50.0, 'drop_lowest' => 1]);
    $quizzes->id = 1;
    $projects = new AssessmentCategory(['name' => 'Projects', 'weight' => 50.0, 'drop_lowest' => 0]);
    $projects->id = 2;

    // Quizzes: 4/10 (40%, dropped), 9/10 (90%), 10/10 (100%) -> remaining 19/20 = 95%
    $q1 = new Assessment(['assessment_category_id' => 1, 'max_points' => 10]);
    $q1->id = 1;
    $q2 = new Assessment(['assessment_category_id' => 1, 'max_points' => 10]);
    $q2->id = 2;
    $q3 = new Assessment(['assessment_category_id' => 1, 'max_points' => 10]);
    $q3->id = 3;

    // Project: 80/100 = 80%
    $p1 = new Assessment(['assessment_category_id' => 2, 'max_points' => 100]);
    $p1->id = 4;

    $scores = collect([
        1 => new AssessmentScore(['assessment_id' => 1, 'points_earned' => 4, 'is_excused' => false]),
        2 => new AssessmentScore(['assessment_id' => 2, 'points_earned' => 9, 'is_excused' => false]),
        3 => new AssessmentScore(['assessment_id' => 3, 'points_earned' => 10, 'is_excused' => false]),
        4 => new AssessmentScore(['assessment_id' => 4, 'points_earned' => 80, 'is_excused' => false]),
    ]);

    $weightedDropFormula = new TermGradeFormula([
        'computation_mode' => GradeComputationMode::WeightedCategories,
        'missing_score_policy' => MissingScorePolicy::Exclude,
        'round_precision' => 2,
        'letter_scale' => TermGradeFormula::DEFAULT_LETTER_SCALE,
    ]);

    $weighted = $calculator->computeFromPreparedData(
        categories: collect([$quizzes, $projects]),
        assessmentsByCategory: collect([1 => collect([$q1, $q2, $q3]), 2 => collect([$p1])]),
        studentScores: $scores,
        formula: $weightedDropFormula,
    );

    // Weighted: (95 * 50 + 80 * 50) / 100 = 87.50% (B+)
    expect($weighted['percentage'])->toBe(87.5)
        ->and($weighted['letter_grade'])->toBe('B+')
        ->and($weighted['categories'][1]['percentage'])->toBe(95.0);

    // Total points mode (with same drop-lowest remaining items: 19 + 80 = 99 out of 20 + 100 = 120 => 82.50%)
    $totalPointsFormula = new TermGradeFormula([
        'computation_mode' => GradeComputationMode::TotalPoints,
        'missing_score_policy' => MissingScorePolicy::Exclude,
        'round_precision' => 2,
        'letter_scale' => TermGradeFormula::DEFAULT_LETTER_SCALE,
    ]);

    $totalPoints = $calculator->computeFromPreparedData(
        categories: collect([$quizzes, $projects]),
        assessmentsByCategory: collect([1 => collect([$q1, $q2, $q3]), 2 => collect([$p1])]),
        studentScores: $scores,
        formula: $totalPointsFormula,
    );

    expect($totalPoints['percentage'])->toBe(82.5)
        ->and($totalPoints['letter_grade'])->toBe('B-');
});
