<?php

namespace App\Services\Grades;

use App\Enums\EnrollmentStatus;
use App\Enums\GradeComputationMode;
use App\Enums\MissingScorePolicy;
use App\Models\Assessment;
use App\Models\AssessmentCategory;
use App\Models\AssessmentScore;
use App\Models\Enrollment;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\TermGradeFormula;
use Illuminate\Support\Collection;

class TermGradeCalculator
{
    public function resolveFormula(SchoolClass $schoolClass): TermGradeFormula
    {
        $classOverride = TermGradeFormula::query()
            ->where('school_class_id', $schoolClass->id)
            ->where('is_active', true)
            ->first();

        if ($classOverride !== null) {
            return $classOverride;
        }

        $schoolDefault = TermGradeFormula::query()
            ->whereNull('school_class_id')
            ->where('is_active', true)
            ->first();

        return $schoolDefault ?? TermGradeFormula::defaultInstance($schoolClass->school_id);
    }

    /**
     * Compute term grades and category breakdowns for every actively enrolled student in a class.
     *
     * @return Collection<int, array{percentage: float|null, letter_grade: string|null, categories: array<int, array{category_id: int, name: string, weight: float, percentage: float|null, earned: float, max_points: float, graded_count: int, total_count: int}>}>
     */
    public function calculateForClass(SchoolClass $schoolClass, bool $onlyPublished = false): Collection
    {
        $studentIds = Enrollment::query()
            ->where('school_class_id', $schoolClass->id)
            ->where('status', EnrollmentStatus::Enrolled)
            ->pluck('student_id');

        if ($studentIds->isEmpty()) {
            return collect();
        }

        $formula = $this->resolveFormula($schoolClass);
        $categories = $schoolClass->assessmentCategories()->get();
        $assessments = $schoolClass->assessments()
            ->when($onlyPublished, fn ($query) => $query->where('is_published', true))
            ->get();

        $scores = AssessmentScore::query()
            ->whereIn('assessment_id', $assessments->pluck('id'))
            ->whereIn('student_id', $studentIds)
            ->get()
            ->groupBy('student_id')
            ->map(fn (Collection $studentScores): Collection => $studentScores->keyBy('assessment_id'));

        $assessmentsByCategory = $assessments->groupBy('assessment_category_id');

        return $studentIds->mapWithKeys(function (int $studentId) use ($categories, $assessmentsByCategory, $scores, $formula): array {
            $studentScores = $scores->get($studentId, collect());

            return [
                $studentId => $this->computeFromPreparedData(
                    categories: $categories,
                    assessmentsByCategory: $assessmentsByCategory,
                    studentScores: $studentScores,
                    formula: $formula,
                ),
            ];
        });
    }

    /**
     * Compute term grade and category breakdown for one student in one class.
     *
     * @return array{percentage: float|null, letter_grade: string|null, categories: array<int, array{category_id: int, name: string, weight: float, percentage: float|null, earned: float, max_points: float, graded_count: int, total_count: int}>}
     */
    public function calculateForStudent(SchoolClass $schoolClass, Student $student, bool $onlyPublished = false): array
    {
        $formula = $this->resolveFormula($schoolClass);
        $categories = $schoolClass->assessmentCategories()->get();
        $assessments = $schoolClass->assessments()
            ->when($onlyPublished, fn ($query) => $query->where('is_published', true))
            ->get();

        $studentScores = AssessmentScore::query()
            ->whereIn('assessment_id', $assessments->pluck('id'))
            ->where('student_id', $student->id)
            ->get()
            ->keyBy('assessment_id');

        return $this->computeFromPreparedData(
            categories: $categories,
            assessmentsByCategory: $assessments->groupBy('assessment_category_id'),
            studentScores: $studentScores,
            formula: $formula,
        );
    }

    /**
     * Pure computation core over preloaded categories, assessments, scores, and formula.
     *
     * @param  Collection<int, AssessmentCategory>  $categories
     * @param  Collection<int, Collection<int, Assessment>>  $assessmentsByCategory
     * @param  Collection<int, AssessmentScore>  $studentScores
     * @return array{percentage: float|null, letter_grade: string|null, categories: array<int, array{category_id: int, name: string, weight: float, percentage: float|null, earned: float, max_points: float, graded_count: int, total_count: int}>}
     */
    public function computeFromPreparedData(
        Collection $categories,
        Collection $assessmentsByCategory,
        Collection $studentScores,
        TermGradeFormula $formula,
    ): array {
        $categoryBreakdown = [];
        $weightedSum = 0.0;
        $activeWeightSum = 0.0;
        $overallEarned = 0.0;
        $overallMax = 0.0;

        foreach ($categories as $category) {
            /** @var Collection<int, Assessment> $categoryAssessments */
            $categoryAssessments = $assessmentsByCategory->get($category->id, collect());

            $eligibleItems = [];
            $gradedCount = 0;

            foreach ($categoryAssessments as $assessment) {
                /** @var AssessmentScore|null $score */
                $score = $studentScores->get($assessment->id);

                if ($score !== null && $score->is_excused) {
                    continue;
                }

                $maxPoints = (float) $assessment->max_points;

                if ($maxPoints <= 0.0) {
                    continue;
                }

                if ($score === null || $score->points_earned === null) {
                    if ($formula->missing_score_policy === MissingScorePolicy::Zero) {
                        $eligibleItems[] = [
                            'earned' => 0.0,
                            'max' => $maxPoints,
                            'ratio' => 0.0,
                        ];
                    }

                    continue;
                }

                $gradedCount++;
                $earned = (float) $score->points_earned;
                $eligibleItems[] = [
                    'earned' => $earned,
                    'max' => $maxPoints,
                    'ratio' => $earned / $maxPoints,
                ];
            }

            if ($category->drop_lowest > 0 && count($eligibleItems) > $category->drop_lowest) {
                usort($eligibleItems, static fn (array $a, array $b): int => $a['ratio'] <=> $b['ratio']);
                $eligibleItems = array_slice($eligibleItems, $category->drop_lowest);
            }

            $catEarned = array_sum(array_column($eligibleItems, 'earned'));
            $catMax = array_sum(array_column($eligibleItems, 'max'));
            $catPercentage = $catMax > 0.0
                ? round(($catEarned / $catMax) * 100.0, $formula->round_precision, PHP_ROUND_HALF_UP)
                : null;

            $overallEarned += $catEarned;
            $overallMax += $catMax;

            if ($catMax > 0.0 && $category->weight > 0.0) {
                $catExactPercentage = ($catEarned / $catMax) * 100.0;
                $weightedSum += $catExactPercentage * (float) $category->weight;
                $activeWeightSum += (float) $category->weight;
            }

            $categoryBreakdown[$category->id] = [
                'category_id' => $category->id,
                'name' => $category->name,
                'weight' => (float) $category->weight,
                'percentage' => $catPercentage,
                'earned' => round($catEarned, 2),
                'max_points' => round($catMax, 2),
                'graded_count' => $gradedCount,
                'total_count' => $categoryAssessments->count(),
            ];
        }

        $rawPercentage = match ($formula->computation_mode) {
            GradeComputationMode::TotalPoints => $overallMax > 0.0
                ? ($overallEarned / $overallMax) * 100.0
                : null,
            GradeComputationMode::WeightedCategories => $activeWeightSum > 0.0
                ? ($weightedSum / $activeWeightSum)
                : null,
        };

        if ($rawPercentage === null) {
            return [
                'percentage' => null,
                'letter_grade' => null,
                'categories' => $categoryBreakdown,
            ];
        }

        $finalPercentage = round($rawPercentage, $formula->round_precision, PHP_ROUND_HALF_UP);

        return [
            'percentage' => $finalPercentage,
            'letter_grade' => $this->mapLetterGrade($finalPercentage, $formula->letter_scale ?? TermGradeFormula::DEFAULT_LETTER_SCALE),
            'categories' => $categoryBreakdown,
        ];
    }

    /**
     * @param  list<array{min: float|int, grade: string}>  $letterScale
     */
    public function mapLetterGrade(float $percentage, array $letterScale): string
    {
        usort($letterScale, static fn (array $a, array $b): int => (float) $b['min'] <=> (float) $a['min']);

        foreach ($letterScale as $entry) {
            if ($percentage >= (float) $entry['min']) {
                return (string) $entry['grade'];
            }
        }

        return 'F';
    }
}
