<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pemeriksaan akses di SERVER (SRS 2.6), dipakai setelah middleware 'auth':
 * 1) akun harus aktif (provider juga harus terverifikasi), kalau tidak sesi dihentikan;
 * 2) role harus termasuk yang diizinkan, kalau tidak 403.
 * Pemakaian: EnsureRole::class.':admin,superadmin'
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        $blocked = ! $user->is_active
            || ($user->role === Role::Provider && ! $user->providerProfile?->isApproved());

        if ($blocked) {
            $loginRoute = $user->role->loginRoute();
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route($loginRoute)
                ->withErrors(['email' => 'Akun belum aktif atau sedang dinonaktifkan. Hubungi Admin MINGLE.']);
        }

        abort_unless(in_array($user->role->value, $roles, true), 403);

        return $next($request);
    }
}
