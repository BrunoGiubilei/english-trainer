<?php

namespace Tests\Unit;

use App\Models\WordReview;
use App\Services\Sm2Service;
use PHPUnit\Framework\TestCase;

class Sm2ServiceTest extends TestCase
{
    public function test_first_success_sets_interval_to_one_day(): void
    {
        $next = (new Sm2Service)->review(null, 5);

        $this->assertSame(1, $next['interval_days']);
        $this->assertSame(2.6, $next['ease']);
        $this->assertSame(0, $next['lapses']);
    }

    public function test_second_success_jumps_to_six_days(): void
    {
        $review = new WordReview(['ease' => 2.5, 'interval_days' => 1, 'lapses' => 0]);

        $next = (new Sm2Service)->review($review, 4);

        $this->assertSame(6, $next['interval_days']);
        $this->assertSame(2.5, $next['ease']);
    }

    public function test_third_success_multiplies_by_ease(): void
    {
        $review = new WordReview(['ease' => 2.5, 'interval_days' => 6, 'lapses' => 0]);

        $next = (new Sm2Service)->review($review, 5);

        $this->assertSame(15, $next['interval_days']);
        $this->assertSame(2.6, $next['ease']);
    }

    public function test_failure_resets_interval_and_counts_lapse(): void
    {
        $review = new WordReview(['ease' => 2.6, 'interval_days' => 15, 'lapses' => 1]);

        $next = (new Sm2Service)->review($review, 2);

        $this->assertSame(1, $next['interval_days']);
        $this->assertSame(2, $next['lapses']);
        $this->assertLessThan(2.6, $next['ease']);
    }

    public function test_ease_never_goes_below_minimum(): void
    {
        $review = new WordReview(['ease' => 1.3, 'interval_days' => 6, 'lapses' => 5]);

        $next = (new Sm2Service)->review($review, 0);

        $this->assertSame(Sm2Service::MIN_EASE, $next['ease']);
    }
}
