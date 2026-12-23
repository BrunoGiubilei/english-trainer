<?php

namespace App\Services;

use App\Models\Attempt;
use App\Models\Sentence;

class LlmFeedbackService
{
    public function __construct(private readonly LlmService $llm) {}

    public function enabled(): bool
    {
        return $this->llm->enabled();
    }

    /**
     * Correção opcional por LLM. Retorna null quando desabilitado ou quando a
     * chamada falha.
     */
    public function feedback(Sentence $sentence, Attempt $attempt): ?string
    {
        if (! $this->enabled()) {
            return null;
        }

        $errors = collect($attempt->diff_json ?? [])
            ->filter(fn ($token) => ($token['type'] ?? 'equal') !== 'equal')
            ->map(function ($token) {
                $target = $token['target'] ?? $token['word'] ?? '';
                $spoken = $token['spoken'] ?? '';

                return match ($token['type']) {
                    'replace' => "disse \"{$spoken}\" em vez de \"{$target}\"",
                    'missing' => "faltou \"{$target}\"",
                    'extra' => "sobrou \"{$spoken}\"",
                    default => '',
                };
            })
            ->filter()
            ->implode('; ');

        try {
            return $this->llm->chat([
                [
                    'role' => 'system',
                    'content' => 'You are an English coach for a Brazilian developer. '
                        .'Give short, concrete feedback in Brazilian Portuguese: what was wrong, '
                        .'why it matters and how to say it correctly. Max 4 short bullet points.',
                ],
                [
                    'role' => 'user',
                    'content' => "Target sentence: {$sentence->en}\n"
                        ."Student said: {$attempt->transcript}\n"
                        ."Score: {$attempt->score}%\n"
                        ."Errors: {$errors}",
                ],
            ], null, 60);
        } catch (LlmException) {
            return null;
        }
    }
}
