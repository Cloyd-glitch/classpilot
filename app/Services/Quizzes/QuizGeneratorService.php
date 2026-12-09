<?php

namespace App\Services\Quizzes;

use App\Enums\QuizQuestionType;
use App\Enums\QuizStatus;
use App\Models\Quiz;
use App\Services\AI\TextCompletionClient;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class QuizGeneratorService
{
    public function __construct(
        private readonly TextCompletionClient $aiClient,
    ) {}

    /**
     * Call the AI provider and persist the generated questions on the quiz.
     *
     * @throws RuntimeException when the response cannot be parsed into questions.
     */
    public function generate(Quiz $quiz): void
    {
        $quiz->loadMissing(['schoolClass.subject', 'schoolClass.section.gradeLevel', 'schoolClass.teacher']);

        $response = $this->aiClient->generate(
            $this->systemPrompt($quiz),
            $this->userPrompt($quiz),
        );

        $questions = $this->parseQuestions($response, $quiz);

        if ($questions === []) {
            throw new RuntimeException('The AI response did not contain any usable questions.');
        }

        DB::transaction(function () use ($quiz, $questions): void {
            $quiz->questions()->delete();

            foreach ($questions as $index => $question) {
                $quiz->questions()->create([
                    ...$question,
                    'school_id' => $quiz->school_id,
                    'sort_order' => $index + 1,
                ]);
            }

            $quiz->update([
                'status' => QuizStatus::Completed,
                'question_count' => count($questions),
                'model' => (string) config('ai.anthropic.model'),
                'error_message' => null,
            ]);
        });
    }

    private function systemPrompt(Quiz $quiz): string
    {
        return 'You are an expert K-12 teacher assistant that writes accurate, age-appropriate quiz questions. '
            .'Respond with ONLY a JSON array of question objects — no markdown fences, no commentary.';
    }

    private function userPrompt(Quiz $quiz): string
    {
        $schoolClass = $quiz->schoolClass;
        $gradeLevel = $schoolClass->section?->gradeLevel?->name ?? 'secondary';

        $allowedTypes = collect($quiz->question_types ?? [])
            ->map(fn ($type): ?QuizQuestionType => QuizQuestionType::tryFrom((string) $type))
            ->filter()
            ->values();

        if ($allowedTypes->isEmpty()) {
            $allowedTypes = collect(QuizQuestionType::cases());
        }

        $typeInstructions = $allowedTypes
            ->map(fn (QuizQuestionType $type): string => match ($type) {
                QuizQuestionType::MultipleChoice => '"multiple_choice" with "options" (exactly 4 strings) and "answer" (the letter A-D of the correct option)',
                QuizQuestionType::TrueFalse => '"true_false" with "answer" ("True" or "False")',
                QuizQuestionType::ShortAnswer => '"short_answer" with "answer" (the expected short answer, max 15 words)',
            })
            ->implode('; ');

        return implode("\n", [
            "Subject: {$schoolClass->subject->name} ({$schoolClass->subject->code})",
            "Grade level: {$gradeLevel}",
            "Section: {$schoolClass->section->name}",
            $quiz->topic ? "Topic/focus: {$quiz->topic}" : null,
            "Generate exactly {$quiz->question_count} questions.",
            "Allowed question types: {$typeInstructions}.",
            'Each question object must have: "type", "question" (the prompt text), "options" (array, only for multiple_choice), "answer" (correct answer), and optionally "explanation".',
            'Vary difficulty across recall, application, and analysis. Avoid trick questions and ambiguous wording.',
        ]);
    }

    /**
     * @return list<array{type: string, prompt: string, options: list<string>|null, correct_answer: string|null, explanation: string|null, points: int}>
     */
    private function parseQuestions(string $response, Quiz $quiz): array
    {
        $decoded = $this->decodeJson($response);

        if (! is_array($decoded)) {
            return [];
        }

        $allowed = collect($quiz->question_types ?? [])
            ->filter(fn ($type): bool => is_string($type) && in_array($type, QuizQuestionType::values(), true))
            ->values()
            ->all();

        if ($allowed === []) {
            $allowed = QuizQuestionType::values();
        }

        $questions = [];

        foreach ($decoded as $item) {
            if (! is_array($item)) {
                continue;
            }

            $type = $item['type'] ?? null;
            $prompt = $item['question'] ?? $item['prompt'] ?? null;

            if (! is_string($type) || ! in_array($type, $allowed, true) || ! is_string($prompt) || trim($prompt) === '') {
                continue;
            }

            $questions[] = $this->normalizeQuestion($type, $prompt, $item);
        }

        return array_slice($questions, 0, $quiz->question_count);
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array{type: string, prompt: string, options: list<string>|null, correct_answer: string|null, explanation: string|null, points: int}
     */
    private function normalizeQuestion(string $type, string $prompt, array $item): array
    {
        $options = null;
        $correctAnswer = isset($item['answer']) ? trim((string) $item['answer']) : null;

        if ($type === QuizQuestionType::MultipleChoice->value) {
            $rawOptions = $item['options'] ?? null;

            if (is_array($rawOptions)) {
                $options = array_values(array_filter(
                    array_map(fn ($option): string => is_string($option) ? trim($option) : '', $rawOptions),
                    fn (string $option): bool => $option !== '',
                ));
            }

            if ($options !== null && $options !== [] && $correctAnswer !== null && preg_match('/^[A-Da-d]$/', $correctAnswer) === 1) {
                $correctAnswer = strtoupper($correctAnswer);
            }
        }

        return [
            'type' => $type,
            'prompt' => trim($prompt),
            'options' => $options !== [] ? $options : null,
            'correct_answer' => $correctAnswer !== '' ? $correctAnswer : null,
            'explanation' => isset($item['explanation']) && is_string($item['explanation']) ? trim($item['explanation']) : null,
            'points' => 1,
        ];
    }

    private function decodeJson(string $response): mixed
    {
        $trimmed = trim($response);
        $trimmed = preg_replace('/^```(?:json)?\s*/i', '', $trimmed) ?? $trimmed;
        $trimmed = preg_replace('/\s*```$/', '', $trimmed) ?? $trimmed;

        $decoded = json_decode($trimmed, true);

        if (is_array($decoded)) {
            return $decoded;
        }

        if (preg_match('/\[.*\]/s', $trimmed, $matches) === 1) {
            return json_decode($matches[0], true);
        }

        return null;
    }
}
