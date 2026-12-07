<?php

namespace Database\Factories;

use App\Models\GradeLevel;
use App\Models\School;
use App\Models\SchoolYear;
use App\Models\Section;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Section>
 */
class SectionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'school_year_id' => fn (array $attributes): int => SchoolYear::factory()->create([
                'school_id' => $attributes['school_id'],
            ])->id,
            'grade_level_id' => fn (array $attributes): int => GradeLevel::factory()->create([
                'school_id' => $attributes['school_id'],
            ])->id,
            'adviser_user_id' => null,
            'name' => 'Section '.fake()->unique()->lexify('???'),
            'capacity' => 30,
        ];
    }

    public function forSchool(School $school): static
    {
        return $this->state(fn (array $attributes): array => [
            'school_id' => $school->id,
        ]);
    }
}
