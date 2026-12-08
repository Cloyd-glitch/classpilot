<?php

namespace Database\Factories;

use App\Enums\GradeComputationMode;
use App\Enums\MissingScorePolicy;
use App\Models\School;
use App\Models\TermGradeFormula;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TermGradeFormula>
 */
class TermGradeFormulaFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'school_class_id' => null,
            'name' => 'Standard Weighted Formula',
            'computation_mode' => GradeComputationMode::WeightedCategories,
            'missing_score_policy' => MissingScorePolicy::Exclude,
            'round_precision' => 2,
            'letter_scale' => TermGradeFormula::DEFAULT_LETTER_SCALE,
            'is_active' => true,
        ];
    }
}
