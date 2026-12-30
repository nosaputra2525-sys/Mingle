<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $h = $response->headers;

        $h->set('X-Content-Type-Options', 'nosniff');
        $h->set('X-Frame-Options', 'DENY');
        $h->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $h->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');
        $h->set('Cross-Origin-Opener-Policy', 'same-origin');
        $h->set('Cross-Origin-Resource-Policy', 'same-origin');
        $h->set('X-Permitted-Cross-Domain-Policies', 'none');

        // Halaman milik user yang login tidak boleh tersimpan di cache/riwayat (tombol Back setelah logout).
        // Gambar publik (/media) tetap boleh di-cache karena memang publik.
        if ($request->user() && ! $request->routeIs('media.show')) {
            $h->set('Cache-Control', 'no-store, private');
        }

        // HSTS + CSP hanya di produksi (server dev Vite memakai ws:// dan inline HMR).
        // Karena CSP melarang style/script inline, JANGAN pakai atribut style="" atau <script> inline di Blade.
        if (app()->isProduction()) {
            $h->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
            $h->set('Content-Security-Policy', "default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data:; font-src 'self'; connect-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
        }

        return $response;
    }
}
