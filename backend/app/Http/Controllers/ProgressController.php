<?php

namespace App\Http\Controllers;

use App\Models\Attempt;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class ProgressController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'text_id' => ['nullable', 'integer', 'exists:texts,id'],
            'target_id' => ['nullable', 'integer', 'exists:targets,id'],
        ]);

        $attempts = Attempt::query()
            ->with('sentence.text')
            ->where('mode', 'reading')
            ->when(
                $request->filled('text_id'),
                fn ($query) => $query->whereHas(
                    'sentence',
                    fn ($sentence) => $sentence->where('text_id', $request->integer('text_id'))
                )
            )
            ->when(
                $request->filled('target_id'),
                fn ($query) => $query->whereHas(
                    'sentence.text',
                    fn ($text) => $text->where('target_id', $request->integer('target_id'))
                )
            )
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $totals = [
            'attempts' => $attempts->count(),
            'avg_score' => round($attempts->avg('score') ?? 0, 1),
            'best_score' => round($attempts->max('score') ?? 0, 1),
            'avg_wpm' => round($attempts->whereNotNull('wpm')->avg('wpm') ?? 0, 1),
            'streak_days' => $this->streakDays($attempts),
        ];

        $byText = $attempts
            ->groupBy(fn (Attempt $attempt) => $attempt->sentence->text_id)
            ->map(function ($group) {
                $text = $group->first()->sentence->text;

                return [
                    'text_id' => $text->id,
                    'title' => $text->title,
                    'kind' => $text->kind,
                    'attempts' => $group->count(),
                    'avg_score' => round($group->avg('score'), 1),
                    'best_score' => round($group->max('score'), 1),
                    'avg_wpm' => round($group->whereNotNull('wpm')->avg('wpm') ?? 0, 1),
                ];
            })
            ->sortByDesc('attempts')
            ->values();

        $recent = $attempts->take(20)->map(fn (Attempt $attempt) => [
            'id' => $attempt->id,
            'sentence_id' => $attempt->sentence_id,
            'sentence' => $attempt->sentence->en,
            'text_title' => $attempt->sentence->text->title,
            'text_kind' => $attempt->sentence->text->kind,
            'score' => $attempt->score,
            'wpm' => $attempt->wpm,
            'created_at' => $attempt->created_at->toIso8601String(),
        ]);

        // últimas 30 tentativas em ordem cronológica para o gráfico de evolução
        $evolution = $attempts->take(30)->reverse()->values()
            ->map(fn (Attempt $attempt) => [
                'date' => $attempt->created_at->toIso8601String(),
                'score' => $attempt->score,
            ]);

        $hardest = $attempts
            ->groupBy('sentence_id')
            ->map(function ($group) {
                $sentence = $group->first()->sentence;

                return [
                    'sentence_id' => $sentence->id,
                    'sentence' => $sentence->en,
                    'text_title' => $sentence->text->title,
                    'attempts' => $group->count(),
                    'avg_score' => round($group->avg('score'), 1),
                    'best_score' => round($group->max('score'), 1),
                ];
            })
            ->sortBy('avg_score')
            ->take(10)
            ->values();

        return response()->json([
            'totals' => $totals,
            'by_text' => $byText,
            'recent' => $recent,
            'evolution' => $evolution,
            'weak_words' => $this->weakWords($attempts),
            'hardest_sentences' => $hardest,
            'score_distribution' => $this->scoreDistribution($attempts),
        ]);
    }

    /**
     * Dias consecutivos de prática, contando a partir de hoje (ou ontem).
     *
     * @param  Collection<int, Attempt>  $attempts
     */
    private function streakDays($attempts): int
    {
        $days = $attempts
            ->map(fn (Attempt $attempt) => $attempt->created_at->toDateString())
            ->unique()
            ->values()
            ->all();

        if ($days === []) {
            return 0;
        }

        $expected = now()->toDateString();
        if ($days[0] !== $expected) {
            $expected = now()->subDay()->toDateString();
        }

        $streak = 0;
        foreach ($days as $day) {
            if ($day !== $expected) {
                break;
            }
            $streak++;
            $expected = date('Y-m-d', strtotime($day.' -1 day'));
        }

        return $streak;
    }

    /**
     * Palavras que mais aparecem no diff como erro (faltou, trocou ou sobrou).
     *
     * @param  Collection<int, Attempt>  $attempts
     * @return Collection<int, array<string, mixed>>
     */
    private function weakWords($attempts)
    {
        $words = [];

        foreach ($attempts as $attempt) {
            foreach ($attempt->diff_json ?? [] as $token) {
                $type = $token['type'] ?? 'equal';
                if ($type === 'equal') {
                    continue;
                }

                $word = $type === 'extra'
                    ? ($token['word'] ?? '')
                    : ($token['target'] ?? $token['word'] ?? '');

                if ($word === '') {
                    continue;
                }

                $words[$word] ??= [
                    'word' => $word,
                    'errors' => 0,
                    'missing' => 0,
                    'replace' => 0,
                    'extra' => 0,
                ];
                $words[$word]['errors']++;
                $words[$word][$type] = ($words[$word][$type] ?? 0) + 1;
            }
        }

        return collect($words)->sortByDesc('errors')->take(15)->values();
    }

    /**
     * @param  Collection<int, Attempt>  $attempts
     * @return array<string, int>
     */
    private function scoreDistribution($attempts): array
    {
        $distribution = ['0-59' => 0, '60-79' => 0, '80-99' => 0, '100' => 0];

        foreach ($attempts as $attempt) {
            $score = (float) $attempt->score;
            match (true) {
                $score >= 100 => $distribution['100']++,
                $score >= 80 => $distribution['80-99']++,
                $score >= 60 => $distribution['60-79']++,
                default => $distribution['0-59']++,
            };
        }

        return $distribution;
    }
}
