<?php

namespace App\Http\Controllers;

use App\Models\Attempt;
use App\Services\LlmFeedbackService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FeedbackController extends Controller
{
    public function status(LlmFeedbackService $service): JsonResponse
    {
        return response()->json(['enabled' => $service->enabled()]);
    }

    public function store(Request $request, LlmFeedbackService $service): JsonResponse
    {
        $data = $request->validate([
            'attempt_id' => ['required', 'integer', 'exists:attempts,id'],
        ]);

        if (! $service->enabled()) {
            return response()->json(['message' => 'Correção por IA não configurada'], 503);
        }

        $attempt = Attempt::with('sentence')->findOrFail($data['attempt_id']);
        $feedback = $service->feedback($attempt->sentence, $attempt);

        if ($feedback === null) {
            return response()->json(['message' => 'Falha ao gerar a correção'], 502);
        }

        return response()->json(['feedback' => $feedback]);
    }
}
