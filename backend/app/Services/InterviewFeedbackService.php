<?php

namespace App\Services;

use App\Models\Attempt;
use App\Models\Sentence;

class InterviewFeedbackService
{
    public function __construct(private readonly LlmService $llm) {}

    public function enabled(): bool
    {
        return $this->llm->enabled();
    }

    /**
     * Correção opcional por LLM para uma resposta de entrevista. Retorna null
     * quando desabilitado, quando a chamada falha ou quando o JSON é inválido.
     *
     * @return array{
     *   answers_question: 'yes'|'partially'|'no',
     *   verdict: string,
     *   strengths: array<int, string>,
     *   improvements: array<int, string>,
     *   suggested_answer: string
     * }|null
     */
    public function feedback(Sentence $question, Attempt $attempt): ?array
    {
        if (! $this->enabled()) {
            return null;
        }

        $analysis = $attempt->diff_json ?? [];

        $metrics = collect([
            isset($analysis['wpm']) ? "WPM: {$analysis['wpm']}" : null,
            isset($analysis['filler_total']) ? "fillers: {$analysis['filler_total']}" : null,
            isset($analysis['repetition_total']) ? "repetitions: {$analysis['repetition_total']}" : null,
        ])->filter()->implode('; ');

        // Trechos em que o reconhecedor de fala teve baixa confiança.
        $uncertain = collect($analysis['segments'] ?? [])
            ->filter(fn ($segment) => ! empty($segment['uncertain']))
            ->map(fn ($segment) => trim((string) ($segment['text'] ?? '')))
            ->filter()
            ->implode(' | ');

        $expected = trim((string) $question->answer_en) ?: '(no model answer available)';

        try {
            $content = $this->llm->chat([
                [
                    'role' => 'system',
                    'content' => 'You are an English interview coach for a Brazilian developer. '
                        .'Evaluate whether the spoken answer actually answers the interview question. '
                        .'Be honest but encouraging. Write feedback in Brazilian Portuguese; the suggested answer in English. '
                        .'Reply with JSON only.',
                ],
                [
                    'role' => 'user',
                    'content' => "Interview question: {$question->en}\n"
                        ."Model answer: {$expected}\n"
                        ."What the candidate said (transcript): {$attempt->transcript}\n"
                        ."Speech metrics: {$metrics}\n"
                        ."Parts the speech recognizer was unsure about: {$uncertain}\n\n"
                        .'Return answers_question (yes, partially or no), a one-paragraph verdict, '
                        .'up to 4 strengths, up to 4 improvements, and a suggested_answer in English.',
                ],
            ], $this->schema(), 90);
        } catch (LlmException) {
            return null;
        }

        $data = json_decode($content, true);

        if (! is_array($data)) {
            return null;
        }

        $verdict = $data['answers_question'] ?? null;

        if (! in_array($verdict, ['yes', 'partially', 'no'], true)) {
            return null;
        }

        return [
            'answers_question' => $verdict,
            'verdict' => trim((string) ($data['verdict'] ?? '')),
            'strengths' => $this->stringList($data['strengths'] ?? []),
            'improvements' => $this->stringList($data['improvements'] ?? []),
            'suggested_answer' => trim((string) ($data['suggested_answer'] ?? '')),
        ];
    }

    /**
     * @return array<int, string>
     */
    private function stringList(mixed $value): array
    {
        return array_values(array_filter(
            array_map(fn ($item) => trim((string) $item), (array) $value),
            fn ($item) => $item !== ''
        ));
    }

    /**
     * @return array<string, mixed>
     */
    private function schema(): array
    {
        return [
            'type' => 'object',
            'additionalProperties' => false,
            'properties' => [
                'answers_question' => ['type' => 'string', 'enum' => ['yes', 'partially', 'no']],
                'verdict' => ['type' => 'string'],
                'strengths' => ['type' => 'array', 'items' => ['type' => 'string']],
                'improvements' => ['type' => 'array', 'items' => ['type' => 'string']],
                'suggested_answer' => ['type' => 'string'],
            ],
            'required' => ['answers_question', 'verdict', 'strengths', 'improvements', 'suggested_answer'],
        ];
    }
}
