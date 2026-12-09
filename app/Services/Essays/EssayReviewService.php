<?php

namespace App\Services\Essays;

use App\Models\SchoolClass;
use App\Services\AI\TextCompletionClient;
use RuntimeException;

class EssayReviewService
{
    /**
     * Rubric dimensions returned by the model, mapped to display labels.
     *
     * @var array<string, string>
     */
    private const DIMENSIONS = [
        'grammar_mechanics' => 'Grammar & Mechanics',
        'organization_structure' => 'Organization & Structure',
        'ideas_evidence' => 'Ideas & Evidence',
        'voice_style' => 'Voice & Style',
    ];

    public function __construct(
        private readonly TextCompletionClient $aiClient,
    ) {}

    /**
     * Send the essay to the AI provider and return a structured review.
     *
     * @return array{
     *     overall_score: float,
     *     summary: string,
     *     strengths: list<string>,
     *     improvements: list<string>,
     *     dimensions: list<array{key: string, label: string, score: float, comment: string}>,
     * }
     *
     * @throws RuntimeException when the response cannot be parsed into a review.
     */
    public function review(SchoolClass $schoolClass, string $essayText, ?string $focus = null): array
    {
        $schoolClass->loadMissing(['subject', 'section.gradeLevel']);

        $response = $this->aiClient->generate(
            $this->systemPrompt(),
            $this->userPrompt($schoolClass, $essayText, $focus),
        );

        $review = $this->parseReview($response);

        if ($review === null) {
            throw new RuntimeException('The AI response could not be parsed into a review.');
        }

        return $review;
    }

    private function systemPrompt(): string
    {
        return 'You are an experienced K-12 teacher giving formative feedback on student essays. '
            .'Be specific, encouraging, and constructive — never grade on effort alone. '
            .'Respond with ONLY a JSON object — no markdown fences, no commentary.';
    }

    private function userPrompt(SchoolClass $schoolClass, string $essayText, ?string $focus): string
    {
        $gradeLevel = $schoolClass->section?->gradeLevel?->name ?? 'secondary';
        $dimensionSpec = collect(self::DIMENSIONS)
            ->map(fn (string $label, string $key): string => "\"{$key}\" ({$label})")
            ->implode(', ');

        return implode("\n", array_filter([
            "Subject: {$schoolClass->subject->name} ({$schoolClass->subject->code})",
            "Grade level: {$gradeLevel}",
            'Review the following student essay.',
            $focus ? "Teacher focus/instructions: {$focus}" : null,
            '',
            'Return a JSON object with exactly these keys:',
            '"overall_score": number from 1 to 5 (overall quality),',
            '"summary": 2-3 sentence overall assessment,',
            '"strengths": array of 2-4 specific strengths quoted or referenced from the essay,',
            '"improvements": array of 2-4 concrete, actionable suggestions,',
            '"dimensions": object with one entry per rubric dimension — '.$dimensionSpec.'. Each entry is an object with "score" (1-5) and "comment" (1-2 sentences referencing the essay).',
            '',
            '--- ESSAY START ---',
            $essayText,
            '--- ESSAY END ---',
        ]));
    }

    /**
     * @return array{overall_score: float, summary: string, strengths: list<string>, improvements: list<string>, dimensions: list<array{key: string, label: string, score: float, comment: string}>}|null
     */
    private function parseReview(string $response): ?array
    {
        $decoded = $this->decodeJson($response);

        if (! is_array($decoded)) {
            return null;
        }

        $summary = isset($decoded['summary']) && is_string($decoded['summary']) ? trim($decoded['summary']) : '';
        $overallScore = isset($decoded['overall_score']) && is_numeric($decoded['overall_score'])
            ? max(1.0, min(5.0, (float) $decoded['overall_score']))
            : null;

        if ($summary === '' || $overallScore === null || ! isset($decoded['dimensions']) || ! is_array($decoded['dimensions'])) {
            return null;
        }

        $dimensions = [];

        foreach (self::DIMENSIONS as $key => $label) {
            $raw = $decoded['dimensions'][$key] ?? null;

            if (! is_array($raw)) {
                continue;
            }

            $score = isset($raw['score']) && is_numeric($raw['score'])
                ? max(1.0, min(5.0, (float) $raw['score']))
                : null;
            $comment = isset($raw['comment']) && is_string($raw['comment']) ? trim($raw['comment']) : '';

            if ($score === null || $comment === '') {
                continue;
            }

            $dimensions[] = [
                'key' => $key,
                'label' => $label,
                'score' => $score,
                'comment' => $comment,
            ];
        }

        if ($dimensions === []) {
            return null;
        }

        return [
            'overall_score' => $overallScore,
            'summary' => $summary,
            'strengths' => $this->stringList($decoded['strengths'] ?? null),
            'improvements' => $this->stringList($decoded['improvements'] ?? null),
            'dimensions' => $dimensions,
        ];
    }

    /**
     * @return list<string>
     */
    private function stringList(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        return array_values(array_slice(array_filter(array_map(
            fn ($item): string => is_string($item) ? trim($item) : '',
            $value,
        ), fn (string $item): bool => $item !== ''), 0, 6));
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

        if (preg_match('/\{.*\}/s', $trimmed, $matches) === 1) {
            return json_decode($matches[0], true);
        }

        return null;
    }
}
