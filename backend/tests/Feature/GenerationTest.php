<?php

namespace Tests\Feature;

use App\Models\Target;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GenerationTest extends TestCase
{
    use RefreshDatabase;

    private function target(): Target
    {
        return Target::create([
            'title' => 'Backend at Acme',
            'company' => 'Acme',
            'job_description' => 'PHP, Laravel and Kafka.',
            'technologies' => ['PHP', 'Kafka'],
        ]);
    }

    private function configureLlm(): void
    {
        $settings = app(SettingsService::class);
        $settings->set(SettingsService::LLM_API_KEY, 'secret-key-123');
        $settings->set(SettingsService::LLM_BASE_URL, 'https://llm.test/v1');
        $settings->set(SettingsService::LLM_MODEL, 'test-model');
    }

    /**
     * @return array<string, mixed>
     */
    private function fakeContent(): array
    {
        return [
            'texts' => [
                ['title' => 'Intro gerada', 'kind' => 'intro', 'sentences' => ['Hi, I am Alex.', 'I am a developer.']],
                ['title' => 'Perguntas geradas', 'kind' => 'interview', 'sentences' => ['Tell me about yourself.']],
            ],
            'words' => [
                ['term' => 'Kafka', 'translation_pt' => 'mensageria', 'phonetic' => 'KAHF-kah', 'tech_tag' => 'messaging'],
            ],
        ];
    }

    private function fakeLlm(string $content): void
    {
        Http::fake([
            'llm.test/*' => Http::response(['choices' => [['message' => ['content' => $content]]]]),
        ]);
    }

    public function test_generation_returns_preview_and_can_be_approved(): void
    {
        $this->configureLlm();
        $this->fakeLlm(json_encode($this->fakeContent()));
        $target = $this->target();

        $response = $this->postJson('/api/generations', [
            'target_id' => $target->id,
            'options' => ['questions' => 3],
        ])
            ->assertCreated()
            ->assertJsonPath('status', 'draft')
            ->assertJsonPath('content.texts.0.title', 'Intro gerada')
            ->assertJsonPath('content.words.0.term', 'Kafka');

        $id = $response->json('id');
        $this->assertDatabaseHas('generations', ['id' => $id, 'status' => 'draft']);

        $this->postJson("/api/generations/{$id}/approve")
            ->assertOk()
            ->assertJsonPath('texts', 2)
            ->assertJsonPath('words', 1)
            ->assertJsonPath('status', 'approved');

        $this->assertDatabaseHas('texts', ['title' => 'Intro gerada', 'source' => 'ai', 'target_id' => $target->id]);
        $this->assertDatabaseHas('sentences', ['en' => 'I am a developer.', 'position' => 2]);
        $this->assertDatabaseHas('words', ['term' => 'Kafka', 'source' => 'ai']);
        $this->assertDatabaseHas('generations', ['id' => $id, 'status' => 'approved']);

        // não pode aprovar duas vezes
        $this->postJson("/api/generations/{$id}/approve")->assertStatus(422);
    }

    public function test_generation_can_be_discarded(): void
    {
        $this->configureLlm();
        $this->fakeLlm(json_encode($this->fakeContent()));

        $id = $this->postJson('/api/generations', ['target_id' => $this->target()->id])->json('id');

        $this->postJson("/api/generations/{$id}/discard")
            ->assertOk()
            ->assertJsonPath('status', 'discarded');

        $this->postJson("/api/generations/{$id}/approve")->assertStatus(422);
    }

    public function test_generation_requires_llm_configuration(): void
    {
        $this->postJson('/api/generations', ['target_id' => $this->target()->id])
            ->assertStatus(502)
            ->assertJsonPath('message', fn ($message) => str_contains($message, 'não configurado'));
    }

    public function test_invalid_llm_json_returns_502(): void
    {
        $this->configureLlm();
        $this->fakeLlm('this is not json');

        $this->postJson('/api/generations', ['target_id' => $this->target()->id])
            ->assertStatus(502);
    }

    public function test_incomplete_llm_content_returns_502(): void
    {
        $this->configureLlm();
        $this->fakeLlm(json_encode(['texts' => [['title' => 'x', 'kind' => 'intro']]]));

        $this->postJson('/api/generations', ['target_id' => $this->target()->id])
            ->assertStatus(502);
    }
}
