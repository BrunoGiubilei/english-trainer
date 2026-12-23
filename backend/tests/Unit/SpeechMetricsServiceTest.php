<?php

namespace Tests\Unit;

use App\Services\SpeechMetricsService;
use PHPUnit\Framework\TestCase;

class SpeechMetricsServiceTest extends TestCase
{
    public function test_counts_fillers_words_and_wpm(): void
    {
        $result = (new SpeechMetricsService)->analyze(
            'I I think, uh, this is like a good good idea, um.',
            10.0
        );

        $this->assertSame(12, $result['word_count']);
        $this->assertSame(72.0, $result['wpm']);
        $this->assertSame(['uh' => 1, 'like' => 1, 'um' => 1], $result['fillers']);
        $this->assertSame(3, $result['filler_total']);
        $this->assertSame(['i' => 1, 'good' => 1], $result['repetitions']);
        $this->assertSame(2, $result['repetition_total']);
    }

    public function test_empty_transcript(): void
    {
        $result = (new SpeechMetricsService)->analyze('', 5.0);

        $this->assertSame(0, $result['word_count']);
        $this->assertSame(0.0, $result['wpm']);
        $this->assertSame([], $result['fillers']);
        $this->assertSame([], $result['repetitions']);
    }
}
