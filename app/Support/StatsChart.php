<?php

namespace App\Support;

/**
 * Menghitung geometri grafik SVG di server (tanpa pustaka JavaScript): batang = kunjungan,
 * garis = pengunjung unik harian. Hanya angka yang dikeluarkan, sehingga aman dirender di Blade.
 */
class StatsChart
{
    public const WIDTH = 820;

    public const HEIGHT = 280;

    /** Sumbu Y dibulatkan ke angka "cantik" (1, 2, 2.5, 5, 10 × 10^n). */
    public static function niceMax(float $value): int
    {
        if ($value <= 4) {
            return 4;
        }
        $magnitude = 10 ** floor(log10($value));
        foreach ([1, 2, 2.5, 5, 10] as $step) {
            if ($value <= $step * $magnitude) {
                return (int) ceil($step * $magnitude);
            }
        }

        return (int) ceil(10 * $magnitude);
    }

    /**
     * @param  array<int, string>  $labels
     * @param  array<int, int>  $views
     * @param  array<int, int>  $visitors
     */
    public static function build(array $labels, array $views, array $visitors): array
    {
        $n = max(1, count($labels));
        $left = 46;
        $right = 12;
        $top = 14;
        $bottom = 30;
        $plotW = self::WIDTH - $left - $right;
        $plotH = self::HEIGHT - $top - $bottom;
        $max = self::niceMax((float) max([1, ...$views, ...$visitors]));
        $band = $plotW / $n;
        $barW = max(1.5, min(46, $band * 0.68));

        $y = fn (float $v): float => round($top + $plotH - ($v / $max) * $plotH, 2);

        $bars = [];
        $points = [];
        $dots = [];
        foreach ($labels as $i => $label) {
            $cx = round($left + $band * $i + $band / 2, 2);
            $v = (int) ($views[$i] ?? 0);
            $u = (int) ($visitors[$i] ?? 0);
            $barY = $y($v);
            $bars[] = ['x' => round($cx - $barW / 2, 2), 'y' => $barY, 'w' => round($barW, 2), 'h' => round($top + $plotH - $barY, 2), 'label' => $label, 'views' => $v, 'visitors' => $u];
            $points[] = $cx.','.$y($u);
            $dots[] = ['x' => $cx, 'y' => $y($u)];
        }

        $ticks = [];
        for ($i = 0; $i <= 4; $i++) {
            $value = (int) round($max / 4 * $i);
            $ticks[] = ['y' => $y($value), 'label' => number_format($value, 0, ',', '.')];
        }

        $step = (int) max(1, ceil($n / 8));
        $xLabels = [];
        foreach ($labels as $i => $label) {
            if ($i % $step === 0) {
                $xLabels[] = ['x' => round($left + $band * $i + $band / 2, 2), 'text' => $label];
            }
        }

        return [
            'width' => self::WIDTH, 'height' => self::HEIGHT, 'left' => $left, 'right' => self::WIDTH - $right, 'baseline' => $top + $plotH,
            'bars' => $bars, 'line' => implode(' ', $points), 'dots' => $n <= 45 ? $dots : [], 'ticks' => $ticks, 'xLabels' => $xLabels, 'max' => $max,
        ];
    }
}
