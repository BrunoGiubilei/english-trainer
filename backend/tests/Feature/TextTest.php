<?php

namespace Tests\Feature;

use App\Models\Attempt;
use App\Models\Target;
use App\Models\Text;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TextTest extends TestCase
{
    use RefreshDatabase;

    public function test_texts_are_listed_with_sentences(): void
    {
        $text = Text::create(['title' => 'Intro', 'kind' => 'intro']);
        $sentence = $text->sentences()->create(['position' => 1, 'en' => 'Hello world.']);
        Attempt::create([
            'sentence_id' => $sentence->id,
            'mode' => 'reading',
            'transcript' => 'hello world',
            'score' => 80,
            'diff_json' => [],
            'wpm' => 120,
        ]);

        $this->getJson('/api/texts')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.title', 'Intro')
            ->assertJsonPath('0.sentences.0.en', 'Hello world.')
            ->assertJsonPath('0.sentences.0.best_score', 80)
            ->assertJsonPath('0.sentences.0.attempts_count', 1);
    }

    public function test_texts_can_be_filtered_by_kind(): void
    {
        Text::create(['title' => 'Intro', 'kind' => 'intro']);
        Text::create(['title' => 'Questions', 'kind' => 'interview']);

        $this->getJson('/api/texts?kind=interview')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.title', 'Questions');
    }

    public function test_texts_can_be_filtered_by_target_and_archived(): void
    {
        $target = Target::create(['title' => 'Vaga']);
        $text = Text::create(['target_id' => $target->id, 'title' => 'A', 'kind' => 'other']);
        Text::create(['title' => 'B', 'kind' => 'other']);

        $this->getJson("/api/texts?target_id={$target->id}")
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.title', 'A');

        $this->patchJson("/api/texts/{$text->id}/archive", ['archived' => true])
            ->assertOk()
            ->assertJsonPath('is_archived', true);

        $this->getJson('/api/texts')->assertJsonCount(1)->assertJsonPath('0.title', 'B');
        $this->getJson('/api/texts?include_archived=1')->assertJsonCount(2);
    }

    public function test_text_detail_includes_sentences(): void
    {
        $text = Text::create(['title' => 'Intro', 'kind' => 'intro']);
        $text->sentences()->create(['position' => 1, 'en' => 'Hello world.']);

        $this->getJson("/api/texts/{$text->id}")
            ->assertOk()
            ->assertJsonPath('title', 'Intro')
            ->assertJsonCount(1, 'sentences');
    }
}
