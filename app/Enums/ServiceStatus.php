<?php

namespace App\Enums;

enum ServiceStatus: string
{
    case Pending = 'pending';
    case Published = 'published';
    case Rejected = 'rejected';
    case Revision = 'revision';
    case Inactive = 'inactive';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu moderasi',
            self::Published => 'Terbit',
            self::Rejected => 'Ditolak',
            self::Revision => 'Perlu perbaikan',
            self::Inactive => 'Nonaktif',
            self::Archived => 'Diarsipkan',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Pending => 'warn',
            self::Published => 'ok',
            self::Rejected => 'bad',
            self::Revision => 'info',
            self::Inactive => 'neutral',
            self::Archived => 'neutral',
        };
    }
}
