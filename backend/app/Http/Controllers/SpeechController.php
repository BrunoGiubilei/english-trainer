<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Http;

class SpeechController extends Controller
{
    private function baseUrl(): string
    {
        return rtrim((string) config('services.speech.url'), '/');
    }

    public function transcribe(Request $request): JsonResponse
    {
        $request->validate([
            'audio' => 'required|file',
            'hint' => 'nullable|string|max:1000',
        ]);

        $file = $request->file('audio');

        try {
            $response = Http::timeout(180)
                ->attach(
                    'audio',
                    file_get_contents($file->getRealPath()),
                    $file->getClientOriginalName() ?: 'audio.webm'
                )
                ->post(
                    $this->baseUrl().'/transcribe',
                    $request->filled('hint') ? ['hint' => $request->input('hint')] : [],
                );
        } catch (ConnectionException) {
            return response()->json(['message' => 'Serviço de fala indisponível'], 503);
        }

        if ($response->failed()) {
            return response()->json([
                'message' => 'Falha na transcrição',
                'detail' => $response->json('detail') ?? $response->body(),
            ], $response->status());
        }

        return response()->json($response->json());
    }

    public function tts(Request $request): Response|JsonResponse
    {
        $data = $request->validate(['text' => 'required|string']);

        try {
            $response = Http::timeout(180)->post($this->baseUrl().'/tts', $data);
        } catch (ConnectionException) {
            return response()->json(['message' => 'Serviço de fala indisponível'], 503);
        }

        if ($response->failed()) {
            return response()->json(['message' => 'Falha no TTS'], $response->status());
        }

        return response($response->body(), 200, ['Content-Type' => 'audio/wav']);
    }
}
