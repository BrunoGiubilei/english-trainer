<?php

namespace App\Http\Controllers;

use App\Models\Word;
use App\Models\WordReview;
use App\Services\Sm2Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WordController extends Controller
{
    public function due(): JsonResponse
    {
        $words = Word::with('review')->where('is_archived', false)->orderBy('term')->get();

        $due = $words
            ->filter(fn (Word $word) => $word->review === null
                || $word->review->due_at === null
                || $word->review->due_at->lte(now()))
            ->sortBy(fn (Word $word) => $word->review?->due_at?->getTimestamp() ?? 0)
            ->values()
            ->map(fn (Word $word) => $this->serialize($word));

        return response()->json([
            'due' => $due,
            'stats' => [
                'total' => $words->count(),
                'due' => $due->count(),
                'reviewed' => $words->whereNotNull('review')->count(),
            ],
        ]);
    }

    public function review(Request $request, Word $word, Sm2Service $sm2): JsonResponse
    {
        $data = $request->validate([
            'quality' => ['required', 'integer', 'min:0', 'max:5'],
        ]);

        /** @var WordReview $review */
        $review = $word->review()->firstOrNew([]);
        $review->fill($sm2->review($review->exists ? $review : null, $data['quality']));
        $review->save();

        return response()->json([
            'word_id' => $word->id,
            'term' => $word->term,
            'ease' => $review->ease,
            'interval_days' => $review->interval_days,
            'due_at' => $review->due_at->toIso8601String(),
            'lapses' => $review->lapses,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function serialize(Word $word): array
    {
        return [
            'id' => $word->id,
            'term' => $word->term,
            'translation_pt' => $word->translation_pt,
            'tech_tag' => $word->tech_tag,
            'phonetic' => $word->phonetic,
            'review' => $word->review ? [
                'ease' => $word->review->ease,
                'interval_days' => $word->review->interval_days,
                'due_at' => $word->review->due_at?->toIso8601String(),
                'lapses' => $word->review->lapses,
            ] : null,
        ];
    }
}
