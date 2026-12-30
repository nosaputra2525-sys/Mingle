<?php

namespace Tests\Unit;

use App\Support\StatsChart;
use PHPUnit\Framework\TestCase;

class StatsChartTest extends TestCase
{
    public function test_nice_max_rounds_up_to_clean_numbers(): void
    {
        $this->assertSame(4, StatsChart::niceMax(0));
        $this->assertSame(4, StatsChart::niceMax(3));
        $this->assertSame(5, StatsChart::niceMax(5));
        $this->assertSame(10, StatsChart::niceMax(7));
        $this->assertSame(20, StatsChart::niceMax(11));
        $this->assertSame(25, StatsChart::niceMax(21));
        $this->assertSame(50, StatsChart::niceMax(26));
        $this->assertSame(100, StatsChart::niceMax(51));
        $this->assertSame(1000, StatsChart::niceMax(900));
        $this->assertSame(2500, StatsChart::niceMax(2400));
    }

    public function test_geometry_is_proportional_and_within_the_canvas(): void
    {
        $labels = ['1', '2', '3', '4'];
        $chart = StatsChart::build($labels, [0, 5, 10, 2], [0, 3, 6, 1]);

        $this->assertCount(4, $chart['bars']);
        $this->assertSame(10, $chart['max']);
        $this->assertCount(5, $chart['ticks']);
        $this->assertSame(0.0, (float) $chart['bars'][0]['h']);                        // nol = tanpa batang
        $this->assertEqualsWithDelta($chart['bars'][2]['h'], $chart['bars'][1]['h'] * 2, 0.05); // 10 = 2 x 5

        foreach ($chart['bars'] as $bar) {
            $this->assertGreaterThanOrEqual($chart['left'], $bar['x']);
            $this->assertLessThanOrEqual($chart['right'], $bar['x'] + $bar['w']);
            $this->assertEqualsWithDelta($chart['baseline'], $bar['y'] + $bar['h'], 0.05);   // batang berdiri di garis dasar
        }
        $this->assertCount(4, explode(' ', $chart['line']));
        $this->assertCount(4, $chart['dots']);
    }

    public function test_empty_and_large_series_do_not_break(): void
    {
        $empty = StatsChart::build([], [], []);
        $this->assertSame([], $empty['bars']);
        $this->assertSame(4, $empty['max']);

        $labels = array_map('strval', range(1, 120));
        $big = StatsChart::build($labels, array_fill(0, 120, 7), array_fill(0, 120, 3));
        $this->assertCount(120, $big['bars']);
        $this->assertSame([], $big['dots']);                // titik disembunyikan bila data padat
        $this->assertLessThanOrEqual(9, count($big['xLabels']));
    }
}
