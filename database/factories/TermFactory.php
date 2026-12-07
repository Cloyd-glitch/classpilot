<?php

namespace Database\Factories;

use App\Models\School;
use App\Models\SchoolYear;
use App\Models\Term;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Term>
 */
class TermFactory extends Factory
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
            'name' => 'Quarter '.fake()->unique()->numberBetween(1, 999),
            'sequence' => 1,
            'starts_on' => '2026-08-15',
            'ends_on' => '2026-10-30',
            'is_current' => false,
        ];
    }

    public function forSchool(School $school): static
    {
        return $this->state(fn (array $attributes): array => [
            'school_id' => $school->id,
        ]);
    }

    public function forSchoolYear(SchoolYear $schoolYear): static
    {
        return $this->state(fn (array $attributes): array => [
            'school_id' => $schoolYear->school_id,
            'school_year_id' => $schoolYear->id,
        ]);
    }

    public function current(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_current' => true,
        ]);
    }
}
