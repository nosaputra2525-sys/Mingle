<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** Konfigurasi dan pemantauan teknis untuk Superadmin (FR-30, FR-31). */
class SystemService
{
    public static function maintenance(): bool
    {
        return SiteSetting::get('system.maintenance') === '1';
    }

    public function setMaintenance(User $actor, bool $on): void
    {
        if (! $actor->is_active || $actor->role !== Role::Superadmin) {
            throw new AuthorizationException('Hanya Superadmin yang boleh mengubah konfigurasi sistem.');
        }
        SiteSetting::put('system.maintenance', $on ? '1' : '0');
        AuditLog::record('Ubah konfigurasi', 'config', 'system.maintenance', 'Mode pemeliharaan '.($on ? 'diaktifkan' : 'dimatikan'), null, $actor->id);
    }

    /** @return list<array{label:string,status:string,detail:string}> status: ok | warn | bad */
    public function health(): array
    {
        $checks = [];
        $add = function (string $label, string $status, string $detail) use (&$checks) {
            $checks[] = compact('label', 'status', 'detail');
        };

        try {
            DB::select('select 1');
            $add('Database', 'ok', 'Terhubung ('.DB::getDriverName().')');
        } catch (\Throwable) {
            $add('Database', 'bad', 'Tidak bisa terhubung');
        }

        try {
            Storage::disk('local')->put('health.tmp', 'ok');
            Storage::disk('local')->delete('health.tmp');
            $add('Penyimpanan privat', 'ok', 'Bisa ditulis');
        } catch (\Throwable) {
            $add('Penyimpanan privat', 'bad', 'storage/app/private tidak bisa ditulis');
        }

        try {
            Cache::put('health', 1, 5);
            $add('Cache', Cache::get('health') === 1 ? 'ok' : 'warn', 'Driver '.config('cache.default'));
        } catch (\Throwable) {
            $add('Cache', 'bad', 'Driver '.config('cache.default').' bermasalah');
        }

        $add('Mode debug', config('app.debug') ? (app()->isProduction() ? 'bad' : 'warn') : 'ok', config('app.debug') ? 'APP_DEBUG=true (wajib false di produksi)' : 'Nonaktif');
        $add('Lingkungan', app()->isProduction() ? 'ok' : 'warn', 'APP_ENV='.app()->environment());
        $add('HTTPS', str_starts_with((string) config('app.url'), 'https://') ? 'ok' : (app()->isProduction() ? 'bad' : 'warn'), 'APP_URL='.config('app.url'));
        $add('Email', config('mail.default') === 'log' ? 'warn' : 'ok', 'MAIL_MAILER='.config('mail.default').(config('mail.default') === 'log' ? ' (email tidak terkirim)' : ''));
        $add('Ekstensi gambar', extension_loaded('gd') && class_exists(\finfo::class) ? 'ok' : 'bad', 'GD '.(extension_loaded('gd') ? 'aktif' : 'tidak ada').', fileinfo '.(class_exists(\finfo::class) ? 'aktif' : 'tidak ada'));
        $add('PHP', version_compare(PHP_VERSION, '8.3.0', '>=') ? 'ok' : 'warn', PHP_VERSION);

        $prod = app()->isProduction();
        $secure = (bool) config('session.secure') || $prod; // di produksi AppServiceProvider memaksanya aktif
        $add('Cookie sesi', $secure && config('session.http_only') ? 'ok' : ($prod ? 'bad' : 'warn'), 'secure='.($secure ? 'ya' : 'tidak').', httponly='.(config('session.http_only') ? 'ya' : 'tidak').', samesite='.config('session.same_site'));

        $dbUser = (string) config('database.connections.'.config('database.default').'.username');
        $add('Akun database', $dbUser === 'root' ? ($prod ? 'bad' : 'warn') : 'ok', $dbUser === 'root' ? 'Memakai root (buat user khusus MINGLE di produksi)' : 'User khusus ('.($dbUser ?: 'n/a').')');

        $add('Password demo', env('SEED_DEMO_PASSWORD') ? ($prod ? 'bad' : 'warn') : 'ok', env('SEED_DEMO_PASSWORD') ? 'SEED_DEMO_PASSWORD terisi (hapus di produksi)' : 'Tidak diatur');

        try {
            $last = SiteSetting::get('system.last_backup_at');
            $age = $last ? \Illuminate\Support\Carbon::parse($last)->diffInHours(now()) : null;
            $add('Backup terakhir', $last === null ? ($prod ? 'bad' : 'warn') : ($age <= 48 ? 'ok' : 'warn'), $last === null ? 'Belum pernah (php artisan mingle:backup)' : \Illuminate\Support\Carbon::parse($last)->translatedFormat('j M Y, H.i').' ('.(int) $age.' jam lalu)');
        } catch (\Throwable) {
            $add('Backup terakhir', 'bad', 'Tidak dapat memeriksa (database tidak terhubung)');
        }

        return $checks;
    }
}
