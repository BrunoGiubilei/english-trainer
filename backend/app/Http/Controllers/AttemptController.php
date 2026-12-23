<?php

namespace App\Http\Controllers;

use App\Models\Attempt;
use App\Models\Sentence;
use App\Services\ScoringService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class AttemptController extends Controller
{
    public function store(Request $request, ScoringService $scoring): JsonResponse
    {
        $data = $request->validate([
            'sentence_id' => ['required', 'integer', 'exists:sentences,id'],
            'audio' => ['required', 'file', 'max:20480'],
            // reading (padrão) | question_repeat (repetir a pergunta na entrevista)
            'mode' => ['nullable', 'in:reading,question_repeat'],
        ]);

        $sentence = Sentence::findOrFail($data['sentence_id']);
        $file = $request->file('audio');

        try {
            $response = Http::timeout(180)
                ->attach(
                    'audio',
                    file_get_contents($file->getRealPath()),
                    $file->getClientOriginalName() ?: 'audio.webm'
                )
                ->post(
                    rtrim((string) config('services.speech.url'), '/').'/transcribe',
                    ['hint' => $sentence->en],
                );
        } catch (ConnectionException) {
            return response()->json(['message' => 'Serviço de fala indisponível'], 503);
        }

        if ($response->failed()) {
            return response()->json(['message' => 'Falha na transcrição'], 502);
        }

        $transcript = (string) ($response->json('text') ?? '');
        $duration = (float) ($response->json('duration') ?? 0);

        $result = $scoring->score($sentence->en, $transcript);

        $wordCount = str_word_count($transcript);
        $wpm = $duration > 0 ? round($wordCount / ($duration / 60), 1) : null;

        $audioPath = $file->store((string) $sentence->id, 'audio');

        $attempt = Attempt::create([
            'sentence_id' => $sentence->id,
            'mode' => $data['mode'] ?? 'reading',
            'audio_path' => $audioPath,
            'transcript' => $transcript,
            'score' => $result['score'],
            'diff_json' => $result['diff'],
            'wpm' => $wpm,
        ]);

        return response()->json([
            'attempt_id' => $attempt->id,
            'transcript' => $transcript,
            'score' => $result['score'],
            'correct' => $result['correct'],
            'target_total' => $result['target_total'],
            'diff' => $result['diff'],
            'errors' => $result['errors'],
            'wpm' => $wpm,
            'duration' => $duration,
        ]);
    }
}
