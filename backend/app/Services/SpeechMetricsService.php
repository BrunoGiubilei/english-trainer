<?php

namespace App\Services;

class SpeechMetricsService
{
    /** Fillers comuns em inglês falado. */
    private const FILLERS = ['uh', 'um', 'er', 'ah', 'hmm', 'like'];

    /**
     * Métricas de uma resposta livre: palavras, WPM, fillers e repetições.
     *
     * @return array{
     *   word_count: int, wpm: float|null,
     *   fillers: array<string, int>, filler_total: int,
     *   repetitions: array<string, int>, repetition_total: int
     * }
     */
    public function analyze(string $transcript, float $durationSeconds): array
    {
        $words = $this->words($transcript);
        $wordCount = count($words);

        $fillers = [];
        foreach ($words as $word) {
            if (in_array($word, self::FILLERS, true)) {
                $fillers[$word] = ($fillers[$word] ?? 0) + 1;
            }
        }

        // palavras repetidas em sequência: "I I think", "the the"
        $repetitions = [];
        for ($i = 1; $i < $wordCount; $i++) {
            if ($words[$i] === $words[$i - 1] && ! in_array($words[$i], self::FILLERS, true)) {
                $repetitions[$words[$i]] = ($repetitions[$words[$i]] ?? 0) + 1;
            }
        }

        return [
            'word_count' => $wordCount,
            'wpm' => $durationSeconds > 0
                ? round($wordCount / ($durationSeconds / 60), 1)
                : null,
            'fillers' => $fillers,
            'filler_total' => array_sum($fillers),
            'repetitions' => $repetitions,
            'repetition_total' => array_sum($repetitions),
        ];
    }

    /**
     * @return string[]
     */
    private function words(string $transcript): array
    {
        $clean = mb_strtolower($transcript);
        $clean = preg_replace("/[^\\p{L}'\\s]+/u", ' ', $clean);

        return preg_split('/\s+/', trim($clean), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }
}
