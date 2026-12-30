<?php

namespace App\Services;

use InvalidArgumentException;

/** Komisi = harga x 3% (FR-24). Hitungan bilangan bulat, pembulatan setengah ke atas. */
final class CommissionCalculator
{
    /** @return array{rate: string, commission: int, net: int} */
    public static function for(int $price, ?int $bps = null): array
    {
        if ($price < 0) {
            throw new InvalidArgumentException('Harga tidak boleh negatif.');
        }

        $bps ??= (int) config('mingle.commission_bps', 300);
        $commission = intdiv($price * $bps + 5000, 10000);

        return [
            'rate' => number_format($bps / 10000, 4, '.', ''),
            'commission' => $commission,
            'net' => $price - $commission,
        ];
    }
}
