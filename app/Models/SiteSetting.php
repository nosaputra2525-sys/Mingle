<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class SiteSetting extends Model
{
    private const CACHE_KEY = 'mingle.site_settings';

    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    /** Semua pengaturan dalam satu cache per-aplikasi + per-request (dipakai layout publik). */
    public static function cached(): array
    {
        if (app()->bound('site.settings')) {
            return app('site.settings');
        }

        $all = Cache::rememberForever(self::CACHE_KEY, fn () => static::query()->pluck('value', 'key')->all());
        app()->instance('site.settings', $all);

        return $all;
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
        Cache::forget(self::CACHE_KEY);
    }
}
