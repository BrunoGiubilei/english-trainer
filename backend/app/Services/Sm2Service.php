<?php

namespace App\Services;

use App\Models\WordReview;
use Illuminate\Support\Carbon;

class Sm2Service
{
    public const DEFAULT_EASE = 2.5;

    public const MIN_EASE = 1.3;

    /**
     * SM-2 simplificado: o intervalo guarda o próprio estágio (0/1 -> 1 -> 6 ->
     * 6*ease...), então não é preciso coluna extra de repetições.
     *
     * @param  int  $quality  0-5 (>= 3 = lembrou)
     * @return array{ease: float, interval_days: int, due_at: Carbon, lapses: int}
     */
    public function review(?WordReview $review, int $quality): array
    {
        $ease = (float) ($review->ease ?? self::DEFAULT_EASE);
        $interval = (int) ($review->interval_days ?? 0);
        $lapses = (int) ($review->lapses ?? 0);

        if ($quality < 3) {
            $lapses++;
            $interval = 1;
        } elseif ($interval < 1) {
            $interval = 1;
        } elseif ($interval === 1) {
            $interval = 6;
        } else {
            $interval = (int) round($interval * $ease);
        }

        $ease += 0.1 - (5 - $quality) * (0.08 + (5 - $quality) * 0.02);
        $ease = max(self::MIN_EASE, round($ease, 2));

        return [
            'ease' => $ease,
            'interval_days' => $interval,
            'due_at' => now()->addDays($interval),
            'lapses' => $lapses,
        ];
    }
}
