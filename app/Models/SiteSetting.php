<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteSetting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    /** Semua pengaturan dalam satu query per request (dipakai layout publik). */
    public static function cached(): array
    {
        return app()->bound('site.settings')
            ? app('site.settings')
            : tap(static::query()->pluck('value', 'key')->all(), fn ($all) => app()->instance('site.settings', $all));
    }

    /** Hanya konfigurasi non-rahasia (SRS 6.14). Jangan simpan secret di sini. */
    public static function get(string $key, ?string $default = null): ?string
    {
        return static::query()->whereKey($key)->value('value') ?? $default;
    }

    public static function put(string $key, ?string $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        app()->forgetInstance('site.settings');
    }
}
