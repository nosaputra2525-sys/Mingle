<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Http\Requests\ChangePasswordRequest;
use App\Http\Requests\UpdateOwnProfileRequest;
use App\Services\AccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountSettingsController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user();
        $layout = match ($user->role) {
            Role::Provider => 'layouts.provider',
            Role::Admin, Role::Superadmin => 'layouts.staff',
            default => 'layouts.public',
        };

        return view('account.settings', [
            'user' => $user,
            'layout' => $layout,
        ]);
    }

    public function updateProfile(UpdateOwnProfileRequest $request, AccountService $accounts): RedirectResponse
    {
        $accounts->updateOwnProfile($request->user(), $request->validated());

        return redirect()->route('account.settings')->with('status', 'Profil akun berhasil diperbarui.');
    }

    public function updatePassword(ChangePasswordRequest $request, AccountService $accounts): RedirectResponse
    {
        $accounts->changeOwnPassword($request->user(), (string) $request->validated('password'));
        $request->session()->regenerate();

        return redirect()->route('account.settings')->with('status', 'Password berhasil diubah.');
    }
}
