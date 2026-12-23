<?php

namespace Tests\Feature;

use App\Models\Attempt;
use App\Models\Sentence;
use App\Models\Target;
use App\Models\Text;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProgressTest extends TestCase
{
    use RefreshDatabase;

    private function attempt(Sentence $sentence, float $score, ?float $wpm = 120.0, array $diff = []): Attempt
    {
        return Attempt::create([
            'sentence_id' => $sentence->id,
            'mode' => 'reading',
            'audio_path' => 'test.webm',
            'transcript' => 'hello',
            'score' => $score,
            'diff_json' => $diff,
            'wpm' => $wpm,
        ]);
    }

    public function test_progress_aggregates_attempts(): void
    {
        $text = Text::create(['title' => 'Intro', 'kind' => 'intro']);
        $first = $text->sentences()->create(['position' => 1, 'en' => 'Hello world.']);
        $second = $text->sentences()->create(['position' => 2, 'en' => 'Bye world.']);

        $this->attempt($first, 80, 100);
        $this->attempt($first, 100, 140, [
            ['type' => 'missing', 'word' => 'the', 'category' => 'article'],
            ['type' => 'replace', 'target' => 'skills', 'spoken' => 'skill', 'category' => 'plural'],
            ['type' => 'extra', 'word' => 'uh', 'category' => 'filler'],
        ]);
        $this->attempt($second, 60, 80);

        $response = $this->getJson('/api/progress');

        $response
            ->assertOk()
            ->assertJsonPath('totals.attempts', 3)
            ->assertJsonPath('totals.avg_score', 80)
            ->assertJsonPath('totals.best_score', 100)
            ->assertJsonPath('totals.avg_wpm', 106.7)
            ->assertJsonPath('totals.streak_days', 1)
            ->assertJsonPath('by_text.0.attempts', 3)
            ->assertJsonPath('by_text.0.avg_score', 80)
            ->assertJsonCount(3, 'recent')
            ->assertJsonCount(3, 'evolution')
            ->assertJsonPath('recent.0.sentence', 'Bye world.')
            ->assertJsonPath('score_distribution.100', 1)
            ->assertJsonPath('score_distribution.80-99', 1)
            ->assertJsonPath('score_distribution.60-79', 1)
            ->assertJsonPath('score_distribution.0-59', 0)
            ->assertJsonPath('hardest_sentences.0.avg_score', 60)
            ->assertJsonCount(3, 'weak_words')
            ->assertJsonFragment(['word' => 'skills', 'errors' => 1])
            ->assertJsonFragment(['word' => 'uh', 'errors' => 1]);
    }

    public function test_progress_can_be_filtered_by_text(): void
    {
        $intro = Text::create(['title' => 'Intro', 'kind' => 'intro']);
        $introSentence = $intro->sentences()->create(['position' => 1, 'en' => 'Hello world.']);
        $tech = Text::create(['title' => 'Tech', 'kind' => 'tech']);
        $techSentence = $tech->sentences()->create(['position' => 1, 'en' => 'PHP rocks.']);

        $this->attempt($introSentence, 90);
        $this->attempt($techSentence, 40);

        $this->getJson("/api/progress?text_id={$intro->id}")
            ->assertOk()
            ->assertJsonPath('totals.attempts', 1)
            ->assertJsonPath('totals.avg_score', 90)
            ->assertJsonPath('by_text.0.title', 'Intro');
    }

    public function test_progress_can_be_filtered_by_target(): void
    {
        $target = Target::create(['title' => 'Vaga']);
        $text = Text::create(['target_id' => $target->id, 'title' => 'A', 'kind' => 'other']);
        $sentence = $text->sentences()->create(['position' => 1, 'en' => 'Hello.']);
        $this->attempt($sentence, 80);

        $this->getJson("/api/progress?target_id={$target->id}")
            ->assertOk()
            ->assertJsonPath('totals.attempts', 1)
            ->assertJsonPath('by_text.0.title', 'A');

        $this->getJson('/api/progress?target_id=999')->assertStatus(422);
    }

    public function test_progress_rejects_unknown_text(): void
    {
        $this->getJson('/api/progress?text_id=999')->assertStatus(422);
    }
}
