<?php

namespace Tests\Unit;

use App\Services\ScoringService;
use App\Services\TextNormalizer;
use PHPUnit\Framework\TestCase;

class ScoringServiceTest extends TestCase
{
    private ScoringService $scoring;

    protected function setUp(): void
    {
        $this->scoring = new ScoringService(new TextNormalizer);
    }

    public function test_exact_match_scores_100(): void
    {
        $result = $this->scoring->score('Hello world.', 'hello world');

        $this->assertSame(100.0, $result['score']);
        $this->assertSame([], $result['errors']);
    }

    public function test_contractions_and_numbers_are_normalized(): void
    {
        $result = $this->scoring->score(
            "I'm a developer since 2024.",
            'i am a developer since twenty twenty four'
        );

        $this->assertSame(100.0, $result['score']);
    }

    public function test_accents_are_ignored(): void
    {
        $result = $this->scoring->score(
            'I live in São Sebastião do Paraíso, Minas Gerais.',
            'i live in sao sebastiao do paraiso minas gerais'
        );

        $this->assertSame(100.0, $result['score']);
    }

    public function test_missing_article_is_categorized(): void
    {
        $result = $this->scoring->score('I am a backend developer', 'i am backend developer');

        $this->assertLessThan(100, $result['score']);
        $this->assertSame(1, $result['errors']['article'] ?? 0);
        $this->assertSame(4, $result['correct']);
        $this->assertSame(5, $result['target_total']);
    }

    public function test_plural_error_is_categorized(): void
    {
        $result = $this->scoring->score('I have many skills', 'i have many skill');

        $this->assertSame(1, $result['errors']['plural'] ?? 0);
    }

    public function test_extra_filler_is_categorized(): void
    {
        $result = $this->scoring->score('I am a developer', 'i am uh a developer');

        $this->assertSame(1, $result['errors']['filler'] ?? 0);
    }

    public function test_wrong_word_becomes_replace(): void
    {
        $result = $this->scoring->score('I work with Java', 'i work with job');

        $types = array_column($result['diff'], 'type');
        $this->assertContains('replace', $types);
        $this->assertSame(1, $result['errors']['word'] ?? 0);
    }

    public function test_empty_transcript_scores_zero(): void
    {
        $result = $this->scoring->score('Hello world', '');

        $this->assertSame(0.0, $result['score']);
    }
}
