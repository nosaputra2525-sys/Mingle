<?php

namespace App\Enums;

enum ReportStatus: string
{
    case Pending = 'pending';
    case Reviewing = 'reviewing';
    case Resolved = 'resolved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Baru',
            self::Reviewing => 'Ditinjau',
            self::Resolved => 'Ditindak',
            self::Rejected => 'Ditolak',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Pending => 'warn',
            self::Reviewing => 'info',
            self::Resolved => 'ok',
            self::Rejected => 'neutral',
        };
    }
}
