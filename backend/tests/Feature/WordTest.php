<?php

namespace Tests\Feature;

use App\Models\Word;
use App\Models\WordReview;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WordTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_words_are_due(): void
    {
        Word::create(['term' => 'PHP', 'translation_pt' => 'linguagem', 'tech_tag' => 'language']);
        Word::create(['term' => 'queue', 'translation_pt' => 'fila', 'tech_tag' => 'concept']);

        $this->getJson('/api/words/due')
            ->assertOk()
            ->assertJsonPath('stats.total', 2)
            ->assertJsonPath('stats.due', 2)
            ->assertJsonPath('stats.reviewed', 0)
            ->assertJsonCount(2, 'due');
    }

    public function test_review_schedules_next_review_with_sm2(): void
    {
        $word = Word::create(['term' => 'Kafka']);

        $this->postJson("/api/words/{$word->id}/review", ['quality' => 5])
            ->assertOk()
            ->assertJsonPath('ease', 2.6)
            ->assertJsonPath('interval_days', 1)
            ->assertJsonPath('lapses', 0);

        $this->assertDatabaseHas('word_reviews', ['word_id' => $word->id, 'interval_days' => 1]);

        // não vence mais hoje
        $this->getJson('/api/words/due')
            ->assertJsonPath('stats.due', 0)
            ->assertJsonPath('stats.reviewed', 1);

        $this->postJson("/api/words/{$word->id}/review", ['quality' => 4])
            ->assertOk()
            ->assertJsonPath('interval_days', 6);
    }

    public function test_failure_resets_and_counts_lapse(): void
    {
        $word = Word::create(['term' => 'Linux']);
        WordReview::create([
            'word_id' => $word->id,
            'ease' => 2.5,
            'interval_days' => 6,
            'due_at' => now()->subDay(),
            'lapses' => 0,
        ]);

        $this->postJson("/api/words/{$word->id}/review", ['quality' => 1])
            ->assertOk()
            ->assertJsonPath('interval_days', 1)
            ->assertJsonPath('lapses', 1);
    }

    public function test_quality_is_validated(): void
    {
        $word = Word::create(['term' => 'React']);

        $this->postJson("/api/words/{$word->id}/review", ['quality' => 7])
            ->assertStatus(422);
    }
}
