<?php

namespace Database\Factories;

use App\Enums\QuizStatus;
use App\Enums\UserRole;
use App\Models\Quiz;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Quiz>
 */
class QuizFactory extends Factory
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
            'created_by_user_id' => fn (array $attributes): int => User::factory()->create([
                'school_id' => $attributes['school_id'],
                'role' => UserRole::Teacher,
            ])->id,
            'title' => fake()->sentence(4),
            'topic' => fake()->sentence(),
            'question_types' => ['multiple_choice'],
            'question_count' => 5,
            'status' => QuizStatus::Pending,
        ];
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => QuizStatus::Completed,
        ]);
    }

    public function forClass(SchoolClass $schoolClass): static
    {
        return $this->state(fn (array $attributes): array => [
            'school_id' => $schoolClass->school_id,
            'school_class_id' => $schoolClass->id,
        ]);
    }
}
