<?php

namespace App\Http\Controllers\Auth;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/** Pendaftaran akun CUSTOMER (opsional). Provider tidak mendaftar sendiri (SRS 2.2). */
class RegisterController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        $user = new User($request->safe()->only(['name', 'email', 'phone']));
        $user->password = $request->validated('password');
        $user->forceFill(['role' => Role::Customer, 'is_active' => true])->save();

        $user->sendEmailVerificationNotification();

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        AuditLog::record('Daftar akun', 'user', $user->id, 'Akun customer baru terdaftar');

        return redirect()->route('verification.notice');
    }
}
