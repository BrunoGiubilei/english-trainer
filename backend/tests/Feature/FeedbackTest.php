<?php

namespace Tests\Feature;

use App\Models\Attempt;
use App\Models\Text;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FeedbackTest extends TestCase
{
    use RefreshDatabase;

    private function attempt(): Attempt
    {
        $text = Text::create(['title' => 'Intro', 'kind' => 'intro']);
        $sentence = $text->sentences()->create(['position' => 1, 'en' => 'I am a developer']);

        return Attempt::create([
            'sentence_id' => $sentence->id,
            'mode' => 'reading',
            'transcript' => 'i am developer',
            'score' => 75,
            'diff_json' => [['type' => 'missing', 'word' => 'a', 'category' => 'article']],
            'wpm' => 100,
        ]);
    }

    private function configureLlm(): void
    {
        $settings = app(SettingsService::class);
        $settings->set(SettingsService::LLM_API_KEY, 'test-key');
        $settings->set(SettingsService::LLM_BASE_URL, 'https://llm.test/v1');
        $settings->set(SettingsService::LLM_MODEL, 'test-model');
    }

    public function test_status_is_disabled_without_api_key(): void
    {
        $this->getJson('/api/feedback/status')
            ->assertOk()
            ->assertJsonPath('enabled', false);
    }

    public function test_feedback_requires_configuration(): void
    {
        $this->postJson('/api/feedback', ['attempt_id' => $this->attempt()->id])
            ->assertStatus(503);
    }

    public function test_feedback_is_generated_when_configured(): void
    {
        $this->configureLlm();
        Http::fake([
            'llm.test/*' => Http::response([
                'choices' => [['message' => ['content' => 'Faltou o artigo "a".']]],
            ]),
        ]);

        $this->getJson('/api/feedback/status')->assertJsonPath('enabled', true);

        $this->postJson('/api/feedback', ['attempt_id' => $this->attempt()->id])
            ->assertOk()
            ->assertJsonPath('feedback', 'Faltou o artigo "a".');

        Http::assertSent(fn ($request) => $request->url() === 'https://llm.test/v1/chat/completions'
            && $request['model'] === 'test-model'
            && str_contains($request['messages'][1]['content'], 'I am a developer'));
    }

    public function test_llm_failure_returns_502(): void
    {
        $this->configureLlm();
        Http::fake(['*' => Http::response(['error' => 'boom'], 500)]);

        $this->postJson('/api/feedback', ['attempt_id' => $this->attempt()->id])
            ->assertStatus(502);
    }
}
