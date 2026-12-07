<?php

namespace Database\Factories;

use App\Enums\StudentStatus;
use App\Models\School;
use App\Models\Section;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Student>
 */
class StudentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'user_id' => null,
            'section_id' => null,
            'student_number' => 'STU-'.fake()->unique()->numberBetween(10000, 99999),
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'email' => fake()->unique()->safeEmail(),
            'status' => StudentStatus::Active,
        ];
    }

    public function forSchool(School $school): static
    {
        return $this->state(fn (array $attributes): array => [
            'school_id' => $school->id,
        ]);
    }

    public function inSection(Section $section): static
    {
        return $this->state(fn (array $attributes): array => [
            'school_id' => $section->school_id,
            'section_id' => $section->id,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => StudentStatus::Inactive,
        ]);
    }
}
