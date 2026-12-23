<?php

namespace App\Http\Controllers;

use App\Services\LlmService;
use App\Services\SettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LlmSettingsController extends Controller
{
    public function __construct(private readonly SettingsService $settings) {}

    public function show(): JsonResponse
    {
        return response()->json($this->settings->llmPublicConfig());
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'base_url' => ['nullable', 'url', 'max:255'],
            'model' => ['nullable', 'string', 'max:100'],
            'api_key' => ['nullable', 'string', 'min:8', 'max:500'],
            'clear_key' => ['nullable', 'boolean'],
        ]);

        if ($request->boolean('clear_key')) {
            $this->settings->set(SettingsService::LLM_API_KEY, null);
        } elseif (filled($data['api_key'] ?? null)) {
            $this->settings->set(SettingsService::LLM_API_KEY, $data['api_key']);
        }

        if (array_key_exists('base_url', $data)) {
            $this->settings->set(SettingsService::LLM_BASE_URL, $data['base_url']);
        }

        if (array_key_exists('model', $data)) {
            $this->settings->set(SettingsService::LLM_MODEL, $data['model']);
        }

        return response()->json($this->settings->llmPublicConfig());
    }

    public function test(LlmService $llm): JsonResponse
    {
        return response()->json($llm->testConnection());
    }
}
