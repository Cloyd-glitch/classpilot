<?php

namespace Database\Factories;

use App\Models\Assessment;
use App\Models\AssessmentScore;
use App\Models\School;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AssessmentScore>
 */
class AssessmentScoreFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'assessment_id' => fn (array $attributes): int => Assessment::factory()->create([
                'school_id' => $attributes['school_id'],
            ])->id,
            'student_id' => fn (array $attributes): int => Student::factory()->create([
                'school_id' => $attributes['school_id'],
            ])->id,
            'points_earned' => 85.00,
            'is_excused' => false,
            'remarks' => null,
            'graded_by_user_id' => null,
            'graded_at' => now(),
        ];
    }
}
