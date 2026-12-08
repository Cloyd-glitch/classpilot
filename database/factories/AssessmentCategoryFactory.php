<?php

namespace Database\Factories;

use App\Models\AssessmentCategory;
use App\Models\School;
use App\Models\SchoolClass;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AssessmentCategory>
 */
class AssessmentCategoryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'school_class_id' => fn (array $attributes): int => SchoolClass::factory()->create([
                'school_id' => $attributes['school_id'],
            ])->id,
            'name' => fake()->unique()->word().' Category',
            'weight' => 25.00,
            'drop_lowest' => 0,
            'sort_order' => 1,
        ];
    }

    public function forClass(SchoolClass $schoolClass): static
    {
        return $this->state(fn (array $attributes): array => [
            'school_id' => $schoolClass->school_id,
            'school_class_id' => $schoolClass->id,
        ]);
    }
}
