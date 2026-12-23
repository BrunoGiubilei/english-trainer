<?php

namespace App\Http\Controllers;

use App\Models\Attempt;
use App\Models\Profile;
use App\Models\Sentence;
use App\Services\InterviewFeedbackService;
use App\Services\LlmException;
use App\Services\LlmService;
use App\Services\SpeechMetricsService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class InterviewController extends Controller
{
    /** avg_logprob abaixo disso indica trecho com baixa confiança da transcrição. */
    private const LOW_CONFIDENCE = -1.0;

    public function store(Request $request, SpeechMetricsService $metrics): JsonResponse
    {
        $data = $request->validate([
            'question_id' => ['required', 'integer', 'exists:sentences,id'],
            'audio' => ['required', 'file', 'max:30720'],
        ]);

        $question = Sentence::findOrFail($data['question_id']);
        $file = $request->file('audio');

        try {
            $response = Http::timeout(180)
                ->attach(
                    'audio',
                    file_get_contents($file->getRealPath()),
                    $file->getClientOriginalName() ?: 'audio.webm'
                )
                ->post(rtrim((string) config('services.speech.url'), '/').'/transcribe');
        } catch (ConnectionException) {
            return response()->json(['message' => 'Serviço de fala indisponível'], 503);
        }

        if ($response->failed()) {
            return response()->json(['message' => 'Falha na transcrição'], 502);
        }

        $transcript = (string) ($response->json('text') ?? '');
        $duration = (float) ($response->json('duration') ?? 0);
        $analysis = $metrics->analyze($transcript, $duration);

        // Guarda a confiança por trecho para a UI marcar o que o Whisper talvez
        // não tenha entendido bem.
        $segments = collect($response->json('segments') ?? [])
            ->map(fn (array $segment) => [
                'start' => (float) ($segment['start'] ?? 0),
                'end' => (float) ($segment['end'] ?? 0),
                'text' => (string) ($segment['text'] ?? ''),
                'avg_logprob' => (float) ($segment['avg_logprob'] ?? 0),
                'uncertain' => ((float) ($segment['avg_logprob'] ?? 0)) < self::LOW_CONFIDENCE,
            ])
            ->values()
            ->all();

        $analysis['segments'] = $segments;
        $analysis['low_confidence_total'] = count(array_filter($segments, fn ($s) => $s['uncertain']));

        $audioPath = $file->store((string) $question->id, 'audio');

        $attempt = Attempt::create([
            'sentence_id' => $question->id,
            'mode' => 'interview',
            'audio_path' => $audioPath,
            'transcript' => $transcript,
            'score' => 0,
            'diff_json' => $analysis,
            'wpm' => $analysis['wpm'],
        ]);

        return response()->json([
            'attempt_id' => $attempt->id,
            'question' => $question->en,
            'transcript' => $transcript,
            'duration' => $duration,
            ...$analysis,
        ]);
    }

    /**
     * Valida com o LLM se a resposta gravada responde à pergunta e sugere melhorias.
     */
    public function feedback(Request $request, InterviewFeedbackService $service): JsonResponse
    {
        $data = $request->validate([
            'attempt_id' => ['required', 'integer', 'exists:attempts,id'],
        ]);

        if (! $service->enabled()) {
            return response()->json(['message' => 'Validação por IA não configurada'], 503);
        }

        $attempt = Attempt::with('sentence')->findOrFail($data['attempt_id']);
        $feedback = $service->feedback($attempt->sentence, $attempt);

        if ($feedback === null) {
            return response()->json(['message' => 'Falha ao validar a resposta'], 502);
        }

        return response()->json($feedback);
    }

    /**
     * Gera (e salva) uma resposta esperada para uma pergunta usando o LLM.
     */
    public function answer(Request $request, LlmService $llm): JsonResponse
    {
        $data = $request->validate([
            'question_id' => ['required', 'integer', 'exists:sentences,id'],
        ]);

        if (! $llm->enabled()) {
            return response()->json(['message' => 'IA não configurada: adicione a chave da API no painel.'], 503);
        }

        $question = Sentence::findOrFail($data['question_id']);
        $profile = Profile::current();

        try {
            $content = $llm->chat(
                [
                    [
                        'role' => 'system',
                        'content' => 'You are an English interview coach for a Brazilian developer. '
                            .'Write a model answer in English: 2-4 short sentences, first person, natural spoken style. '
                            .'Use only the facts given; when a fact is missing use a short bracketed placeholder like [company]. '
                            .'Never invent companies, degrees, dates or achievements. '
                            .'Also give one short tip in Brazilian Portuguese. Reply with JSON only.',
                    ],
                    [
                        'role' => 'user',
                        'content' => "Interview question: {$question->en}\n"
                            ."Person name: {$profile->name}\n"
                            ."Headline: {$profile->headline}\n"
                            ."Location: {$profile->location}\n"
                            ."Years of experience: {$profile->years_experience}\n"
                            ."English level: {$profile->english_level}\n"
                            ."Personal intro: {$profile->personal_intro}",
                    ],
                ],
                [
                    'type' => 'object',
                    'additionalProperties' => false,
                    'properties' => [
                        'answer_en' => ['type' => 'string'],
                        'tips_pt' => ['type' => 'string'],
                    ],
                    'required' => ['answer_en', 'tips_pt'],
                ],
                90
            );
        } catch (LlmException $exception) {
            return response()->json(['message' => $exception->getMessage()], 502);
        }

        $parsed = json_decode($content, true);

        if (! is_array($parsed) || empty(trim((string) ($parsed['answer_en'] ?? '')))) {
            return response()->json(['message' => 'A IA não retornou uma resposta válida'], 502);
        }

        $answer = trim((string) $parsed['answer_en']);
        $tips = trim((string) ($parsed['tips_pt'] ?? ''));

        $question->update([
            'answer_en' => $answer,
            'tips_pt' => $tips !== '' ? $tips : $question->tips_pt,
        ]);

        return response()->json([
            'answer_en' => $question->answer_en,
            'tips_pt' => $question->tips_pt,
        ]);
    }
}
