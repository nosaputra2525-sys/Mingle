<?php

namespace App\Http\Controllers\Auth;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Order;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmailVerificationController extends Controller
{
    public function notice(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        return $user->hasVerifiedEmail()
            ? redirect()->route($user->role->homeRoute())
            : view('auth.verify-email');
    }

    public function verify(EmailVerificationRequest $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user->hasVerifiedEmail()) {
            $request->fulfill();
        }

        // Pesanan tamu dengan email yang sama dihubungkan HANYA setelah email terbukti milik user ini.
        $linked = 0;
        if ($user->role === Role::Customer) {
            $linked = Order::query()
                ->whereNull('user_id')
                ->where('customer_email', mb_strtolower($user->email))
                ->update(['user_id' => $user->id]);
        }

        AuditLog::record('Verifikasi email', 'user', $user->id, "Email terverifikasi, {$linked} pesanan lama dihubungkan");

        return redirect()->route($user->role->homeRoute())->with('status', 'Email berhasil diverifikasi.');
    }

    public function send(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()->route($user->role->homeRoute());
        }

        $user->sendEmailVerificationNotification();

        return back()->with('status', 'Tautan verifikasi baru sudah dikirim.');
    }
}
