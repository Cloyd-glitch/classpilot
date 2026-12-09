<?php

namespace Database\Factories;

use App\Enums\QuizQuestionType;
use App\Models\Quiz;
use App\Models\QuizQuestion;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<QuizQuestion>
 */
class QuizQuestionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'quiz_id' => Quiz::factory(),
            'type' => QuizQuestionType::MultipleChoice,
            'prompt' => fake()->sentence().'?',
            'options' => ['Alpha', 'Beta', 'Gamma', 'Delta'],
            'correct_answer' => 'A',
            'explanation' => null,
            'points' => 1,
            'sort_order' => 1,
        ];
    }

    public function forQuiz(Quiz $quiz): static
    {
        return $this->state(fn (array $attributes): array => [
            'school_id' => $quiz->school_id,
            'quiz_id' => $quiz->id,
        ]);
    }
}
