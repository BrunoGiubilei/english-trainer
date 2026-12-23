<?php

namespace App\Services;

class ScoringService
{
    private const ARTICLES = ['a', 'an', 'the'];

    private const FILLERS = ['uh', 'um', 'hmm', 'er', 'ah', 'like'];

    public function __construct(private readonly TextNormalizer $normalizer) {}

    /**
     * Compara a frase-alvo com a transcrição usando LCS e devolve
     * score (0-100), diff token a token e contagem de erros por categoria.
     *
     * @return array{
     *   score: float, correct: int, target_total: int,
     *   diff: array<int, array<string, string>>,
     *   errors: array<string, int>,
     *   normalized_target: string, normalized_spoken: string
     * }
     */
    public function score(string $target, string $spoken): array
    {
        $targetTokens = $this->normalizer->normalize($target);
        $spokenTokens = $this->normalizer->normalize($spoken);

        $pairs = $this->lcsPairs($targetTokens, $spokenTokens);

        $diff = [];
        $previousTarget = -1;
        $previousSpoken = -1;

        foreach ($pairs as [$targetIndex, $spokenIndex]) {
            $this->appendGap(
                $diff,
                array_slice($targetTokens, $previousTarget + 1, $targetIndex - $previousTarget - 1),
                array_slice($spokenTokens, $previousSpoken + 1, $spokenIndex - $previousSpoken - 1),
            );
            $diff[] = ['type' => 'equal', 'word' => $targetTokens[$targetIndex]];
            $previousTarget = $targetIndex;
            $previousSpoken = $spokenIndex;
        }

        $this->appendGap(
            $diff,
            array_slice($targetTokens, $previousTarget + 1),
            array_slice($spokenTokens, $previousSpoken + 1),
        );

        $total = count($targetTokens);
        $correct = count($pairs);
        $errors = [];

        foreach ($diff as $token) {
            if ($token['type'] !== 'equal' && isset($token['category'])) {
                $errors[$token['category']] = ($errors[$token['category']] ?? 0) + 1;
            }
        }

        return [
            'score' => $total > 0 ? round($correct / $total * 100, 1) : 0.0,
            'correct' => $correct,
            'target_total' => $total,
            'diff' => $diff,
            'errors' => $errors,
            'normalized_target' => implode(' ', $targetTokens),
            'normalized_spoken' => implode(' ', $spokenTokens),
        ];
    }

    /**
     * Índices pareados pelo LCS (palavras em comum, na ordem).
     *
     * @param  string[]  $target
     * @param  string[]  $spoken
     * @return array<int, array{0: int, 1: int}>
     */
    private function lcsPairs(array $target, array $spoken): array
    {
        $n = count($target);
        $m = count($spoken);

        $dp = array_fill(0, $n + 1, array_fill(0, $m + 1, 0));

        for ($i = $n - 1; $i >= 0; $i--) {
            for ($j = $m - 1; $j >= 0; $j--) {
                $dp[$i][$j] = $target[$i] === $spoken[$j]
                    ? 1 + $dp[$i + 1][$j + 1]
                    : max($dp[$i + 1][$j], $dp[$i][$j + 1]);
            }
        }

        $pairs = [];
        $i = 0;
        $j = 0;

        while ($i < $n && $j < $m) {
            if ($target[$i] === $spoken[$j]) {
                $pairs[] = [$i, $j];
                $i++;
                $j++;
            } elseif ($dp[$i + 1][$j] >= $dp[$i][$j + 1]) {
                $i++;
            } else {
                $j++;
            }
        }

        return $pairs;
    }

    /**
     * Trecho sem correspondência: pareia por posição (replace) e o que
     * sobrar vira missing (alvo) ou extra (falado).
     *
     * @param  array<int, array<string, string>>  $diff
     * @param  string[]  $targetGap
     * @param  string[]  $spokenGap
     */
    private function appendGap(array &$diff, array $targetGap, array $spokenGap): void
    {
        $paired = min(count($targetGap), count($spokenGap));

        for ($k = 0; $k < $paired; $k++) {
            $diff[] = [
                'type' => 'replace',
                'target' => $targetGap[$k],
                'spoken' => $spokenGap[$k],
                'category' => $this->categorizeReplace($targetGap[$k], $spokenGap[$k]),
            ];
        }

        for ($k = $paired; $k < count($targetGap); $k++) {
            $diff[] = [
                'type' => 'missing',
                'word' => $targetGap[$k],
                'category' => $this->categorizeMissing($targetGap[$k]),
            ];
        }

        for ($k = $paired; $k < count($spokenGap); $k++) {
            $diff[] = [
                'type' => 'extra',
                'word' => $spokenGap[$k],
                'category' => $this->categorizeExtra($spokenGap[$k]),
            ];
        }
    }

    private function categorizeReplace(string $target, string $spoken): string
    {
        if (in_array($target, self::ARTICLES, true) || in_array($spoken, self::ARTICLES, true)) {
            return 'article';
        }

        if ($target === $spoken.'s' || $target === $spoken.'es' || $target === substr($spoken, 0, -1).'ies') {
            return 'plural';
        }

        if ($target === $spoken.'ed' || $target === $spoken.'d') {
            return 'ed';
        }

        if ($target === $spoken.'ing') {
            return 'ing';
        }

        return 'word';
    }

    private function categorizeMissing(string $word): string
    {
        if (in_array($word, self::ARTICLES, true)) {
            return 'article';
        }

        if (str_ends_with($word, 's') && ! str_ends_with($word, 'ss')) {
            return 'plural';
        }

        if (str_ends_with($word, 'ed')) {
            return 'ed';
        }

        return 'missing';
    }

    private function categorizeExtra(string $word): string
    {
        if (in_array($word, self::ARTICLES, true)) {
            return 'article';
        }

        if (in_array($word, self::FILLERS, true)) {
            return 'filler';
        }

        return 'extra';
    }
}
