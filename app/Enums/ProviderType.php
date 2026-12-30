<?php

namespace App\Enums;

enum ProviderType: string
{
    case Student = 'student';
    case NonStudent = 'non_student';

    public function label(): string
    {
        return match ($this) {
            self::Student => 'Mahasiswa',
            self::NonStudent => 'Non-mahasiswa',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Student => 'info',
            self::NonStudent => 'neutral',
        };
    }
}
