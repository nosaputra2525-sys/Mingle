<?php

namespace App\Enums;

enum ComplaintStatus: string
{
    case Baru = 'baru';
    case Diproses = 'diproses';
    case Selesai = 'selesai';

    public function label(): string
    {
        return match ($this) {
            self::Baru => 'Baru',
            self::Diproses => 'Diproses',
            self::Selesai => 'Selesai',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Baru => 'warn',
            self::Diproses => 'info',
            self::Selesai => 'ok',
        };
    }
}
