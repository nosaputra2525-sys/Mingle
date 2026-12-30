<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Menunggu = 'menunggu';
    case Diterima = 'diterima';
    case Dikerjakan = 'dikerjakan';
    case Selesai = 'selesai';
    case Ditolak = 'ditolak';
    case Dibatalkan = 'dibatalkan';

    public function label(): string
    {
        return match ($this) {
            self::Menunggu => 'Menunggu',
            self::Diterima => 'Diterima',
            self::Dikerjakan => 'Dikerjakan',
            self::Selesai => 'Selesai',
            self::Ditolak => 'Ditolak',
            self::Dibatalkan => 'Dibatalkan',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Menunggu => 'warn',
            self::Diterima => 'info',
            self::Dikerjakan => 'brand',
            self::Selesai => 'ok',
            self::Ditolak => 'bad',
            self::Dibatalkan => 'neutral',
        };
    }

    public function isFinal(): bool
    {
        return in_array($this, [self::Selesai, self::Ditolak, self::Dibatalkan], true);
    }
}
