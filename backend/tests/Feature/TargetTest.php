<?php

namespace Tests\Feature;

use App\Models\Text;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TargetTest extends TestCase
{
    use RefreshDatabase;

    public function test_target_crud_keeps_texts_without_target(): void
    {
        $response = $this->postJson('/api/targets', [
            'title' => 'Backend at Acme',
            'company' => 'Acme',
            'job_description' => 'We need PHP and Kafka.',
            'technologies' => ['PHP', 'Laravel', 'Kafka'],
            'base_text' => 'Vaga de backend',
        ])->assertCreated()->assertJsonPath('technologies.0', 'PHP');

        $id = $response->json('id');

        $this->getJson('/api/targets')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.title', 'Backend at Acme')
            ->assertJsonPath('0.texts_count', 0);

        $this->putJson("/api/targets/{$id}", ['title' => 'Backend at Acme 2'])
            ->assertOk()
            ->assertJsonPath('title', 'Backend at Acme 2');

        $text = Text::create(['target_id' => $id, 'title' => 'Meu texto', 'kind' => 'other']);

        $this->deleteJson("/api/targets/{$id}")->assertOk();
        $this->assertDatabaseHas('texts', ['id' => $text->id, 'target_id' => null]);
    }

    public function test_target_requires_title(): void
    {
        $this->postJson('/api/targets', [])->assertStatus(422);
    }
}
