<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\AuditLog;
use App\Support\Portal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class LoginController extends Controller
{
    /** $portal datang dari default route: customer | provider | admin. */
    public function create(string $portal): View
    {
        return view('auth.login', ['portal' => $portal, 'meta' => Portal::meta($portal)]);
    }

    public function store(LoginRequest $request, string $portal): RedirectResponse
    {
        $meta = Portal::meta($portal);
        $user = $request->authenticate($portal);

        Auth::guard('web')->login($user, $meta['remember'] && $request->boolean('remember'));
        $request->session()->regenerate();

        if (Hash::needsRehash($user->password)) {
            $user->password = (string) $request->input('password');
        }
        $user->last_login_at = now();
        $user->save();

        AuditLog::record('Login', 'user', $user->id, 'Login berhasil lewat portal '.$portal);

        return redirect()->intended(route($user->role->homeRoute()));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();
        $loginRoute = $user->role->loginRoute();

        AuditLog::record('Logout', 'user', $user->id, 'Logout');

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route($loginRoute);
    }
}
