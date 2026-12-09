<?php

namespace App\Services\Quizzes;

use Anthropic\Client;
use App\Services\Quizzes\Contracts\QuizAiClient;
use RuntimeException;

class AnthropicQuizAiClient implements QuizAiClient
{
    public function generate(string $systemPrompt, string $userPrompt): string
    {
        $apiKey = config('ai.anthropic.api_key');

        if (! is_string($apiKey) || $apiKey === '') {
            throw new RuntimeException('AI quiz generation is not configured.');
        }

        $client = new Client(apiKey: $apiKey);

        $message = $client->messages->create(
            maxTokens: (int) config('ai.anthropic.max_tokens', 8192),
            messages: [['role' => 'user', 'content' => $userPrompt]],
            model: (string) config('ai.anthropic.model', 'claude-haiku-4-5'),
            system: $systemPrompt,
        );

        $text = collect($message->content)
            ->filter(fn ($block): bool => ($block->type ?? null) === 'text')
            ->map(fn ($block): string => (string) ($block->text ?? ''))
            ->implode('');

        if (trim($text) === '') {
            throw new RuntimeException('The AI provider returned an empty response.');
        }

        return $text;
    }
}
