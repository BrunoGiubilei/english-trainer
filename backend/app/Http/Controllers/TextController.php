<?php

namespace App\Http\Controllers;

use App\Models\Text;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TextController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'kind' => ['nullable', 'in:intro,interview,tech,other'],
            'target_id' => ['nullable', 'integer', 'exists:targets,id'],
            'include_archived' => ['nullable', 'boolean'],
        ]);

        $texts = $this->withSentenceProgress()
            ->when($request->filled('kind'), fn (Builder $query) => $query->where('kind', $request->string('kind')))
            ->when(
                $request->filled('target_id'),
                fn (Builder $query) => $query->where('target_id', $request->integer('target_id'))
            )
            ->when(
                ! $request->boolean('include_archived'),
                fn (Builder $query) => $query->where('is_archived', false)
            )
            ->orderBy('id')
            ->get();

        return response()->json($texts);
    }

    public function show(Text $text): JsonResponse
    {
        return response()->json($this->withSentenceProgress()->findOrFail($text->id));
    }

    public function archive(Request $request, Text $text): JsonResponse
    {
        $data = $request->validate(['archived' => ['required', 'boolean']]);
        $text->update(['is_archived' => $data['archived']]);

        return response()->json($text);
    }

    /**
     * Inclui em cada frase o melhor score e o número de tentativas de leitura,
     * para a UI marcar o que já foi praticado.
     */
    private function withSentenceProgress(): Builder
    {
        return Text::with(['sentences' => fn ($query) => $query
            ->withMax(
                ['attempts as best_score' => fn ($attempt) => $attempt->where('mode', 'reading')],
                'score'
            )
            ->withCount(
                ['attempts as attempts_count' => fn ($attempt) => $attempt->where('mode', 'reading')]
            ),
        ]);
    }
}
