<?php

namespace App\Http\Controllers\Admin;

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
        $f = $request->validate(['role' => ['nullable', 'in:customer,provider'], 'q' => ['nullable', 'string', 'max:100']]);

        $users = User::query()->whereIn('role', [Role::Customer->value, Role::Provider->value])
            ->when($f['role'] ?? null, fn ($q, $r) => $q->where('role', $r))
            ->when($f['q'] ?? null, fn ($q, $t) => $q->where(fn ($w) => $w->where('email', 'like', '%'.addcslashes($t, '%_\\').'%')->orWhere('name', 'like', '%'.addcslashes($t, '%_\\').'%')))
            ->latest('id')->paginate(15)->withQueryString();

        return view('admin.users', ['users' => $users, 'f' => $f]);
    }

    public function toggle(Request $request, AccountService $accounts, int $id): RedirectResponse
    {
        $user = User::findOrFail($id);
        $accounts->setActive($user, ! $user->is_active, $request->user());

        return back()->with('status', 'Status akun diperbarui.');
    }
}
