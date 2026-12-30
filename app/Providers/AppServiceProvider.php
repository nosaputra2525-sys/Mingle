<?php

namespace App\Providers;

use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Auth\Middleware\RedirectIfAuthenticated;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\DevCommands;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Vite::useHotFile(public_path('mingle-hot'));

        // Jangan jalankan queue worker secara otomatis saat development.
        DevCommands::except('queue');

        // MVP berbahasa Indonesia.
        app()->setLocale('id');

        // Redirect tamu ke halaman login sesuai area.
        Authenticate::redirectUsing(fn (Request $request) => route(match (true) {
            $request->is('admin', 'admin/*', 'sistem', 'sistem/*', 'audit-log') => 'admin.login',
            $request->is('provider', 'provider/*') => 'provider.login',
            default => 'login',
        }));

        // Redirect user yang sudah login ke beranda sesuai role.
        RedirectIfAuthenticated::redirectUsing(
            fn (Request $request) => route($request->user()->role->homeRoute())
        );

        Password::defaults(fn () => app()->isProduction()
            ? Password::min(10)->letters()->numbers()->uncompromised()
            : Password::min(10)->letters()->numbers());

        RateLimiter::for('auth-ip', fn (Request $r) => Limit::perMinute(30)->by($r->ip()));
        RateLimiter::for('register', fn (Request $r) => Limit::perHour(10)->by($r->ip()));
        RateLimiter::for('order', fn (Request $r) => Limit::perMinutes(10, 8)->by($r->ip()));
        RateLimiter::for('track', fn (Request $r) => Limit::perMinute(60)->by($r->ip()));
        RateLimiter::for('report', fn (Request $r) => Limit::perHour(10)->by($r->ip()));
        RateLimiter::for('password-reset', fn (Request $r) => Limit::perMinute(5)->by($r->ip()));

        if ($proxies = config('mingle.trusted_proxies')) {
            config(['trustedproxy.proxies' => $proxies === '*' ? '*' : array_map('trim', explode(',', $proxies))]);
        }

        if (app()->isProduction()) {
            URL::forceScheme('https');

            config([
                'session.secure' => true,
                'session.http_only' => true,
                'session.same_site' => 'lax',
                'session.encrypt' => true,
            ]);
        }
    }
}
