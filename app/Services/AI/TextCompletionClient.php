<?php

namespace App\Services\AI;

interface TextCompletionClient
{
    /**
     * Send a prompt to the AI provider and return the raw text response.
     */
    public function generate(string $systemPrompt, string $userPrompt): string;
}
