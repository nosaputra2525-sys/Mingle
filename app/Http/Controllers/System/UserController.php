<?php

namespace App\Http\Controllers\System;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $f = $request->validate(['role' => ['nullable', 'in:'.implode(',', array_column(Role::cases(), 'value'))], 'q' => ['nullable', 'string', 'max:100']]);

        return view('system.users', [
            'users' => User::query()->when($f['role'] ?? null, fn ($q, $r) => $q->where('role', $r))
                ->when($f['q'] ?? null, fn ($q, $t) => $q->where(fn ($w) => $w->where('email', 'like', '%'.addcslashes($t, '%_\\').'%')->orWhere('name', 'like', '%'.addcslashes($t, '%_\\').'%')))
                ->orderBy('role')->orderBy('name')->paginate(20)->withQueryString(),
            'f' => $f,
            'assignable' => [Role::Customer, Role::Admin, Role::Superadmin],
        ]);
    }

    public function role(Request $request, AccountService $accounts, int $id): RedirectResponse
    {
        $data = $request->validate(['role' => ['required', 'in:customer,admin,superadmin']]);
        $accounts->changeRole(User::findOrFail($id), Role::from($data['role']), $request->user());

        return back()->with('status', 'Role diperbarui.');
    }

    public function toggle(Request $request, AccountService $accounts, int $id): RedirectResponse
    {
        $user = User::findOrFail($id);
        $accounts->setActive($user, ! $user->is_active, $request->user());

        return back()->with('status', 'Status akun diperbarui.');
    }
}
