<?php

namespace Tests\Feature;

use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LlmSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_key_is_stored_encrypted_and_never_exposed(): void
    {
        $this->putJson('/api/settings/llm', [
            'api_key' => 'secret-key-123',
            'model' => 'subq-savant-1.4',
            'base_url' => 'https://api.subq.ai/v1',
        ])
            ->assertOk()
            ->assertJsonPath('configured', true)
            ->assertJsonPath('model', 'subq-savant-1.4')
            ->assertJsonMissingPath('api_key');

        $raw = DB::table('settings')->where('key', SettingsService::LLM_API_KEY)->value('value');
        $this->assertNotSame('secret-key-123', $raw);
        $this->assertSame('secret-key-123', app(SettingsService::class)->get(SettingsService::LLM_API_KEY));

        $this->getJson('/api/settings/llm')
            ->assertOk()
            ->assertJsonPath('configured', true)
            ->assertJsonMissingPath('api_key');
    }

    public function test_key_can_be_cleared(): void
    {
        app(SettingsService::class)->set(SettingsService::LLM_API_KEY, 'secret-key-123');

        $this->putJson('/api/settings/llm', ['clear_key' => true])
            ->assertOk()
            ->assertJsonPath('configured', false);
    }

    public function test_connection_test_uses_configured_llm(): void
    {
        $settings = app(SettingsService::class);
        $settings->set(SettingsService::LLM_API_KEY, 'secret-key-123');
        $settings->set(SettingsService::LLM_BASE_URL, 'https://llm.test/v1');
        $settings->set(SettingsService::LLM_MODEL, 'test-model');

        Http::fake([
            'llm.test/*' => Http::response(['choices' => [['message' => ['content' => 'OK']]]]),
        ]);

        $this->postJson('/api/settings/llm/test')
            ->assertOk()
            ->assertJsonPath('ok', true);

        Http::assertSent(fn ($request) => $request->url() === 'https://llm.test/v1/chat/completions'
            && $request['model'] === 'test-model');
    }

    public function test_connection_test_reports_error_without_key(): void
    {
        $this->postJson('/api/settings/llm/test')
            ->assertOk()
            ->assertJsonPath('ok', false);
    }
}
