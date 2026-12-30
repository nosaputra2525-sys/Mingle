<?php

namespace App\Http\Controllers\Admin;

use App\Enums\VerificationStatus;
use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Models\ProviderProfile;
use App\Services\AccountService;
use App\Services\ProviderAdminService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProviderController extends Controller
{
    public function index(Request $request): View
    {
        $f = $request->validate(['status' => ['nullable', 'in:pending,approved,rejected']]);

        return view('admin.providers', [
            'profiles' => ProviderProfile::query()->with('user')->when($f['status'] ?? null, fn ($q, $s) => $q->where('verification_status', $s))
                ->orderByRaw("case verification_status when 'pending' then 0 else 1 end")->latest('id')->paginate(15)->withQueryString(),
            'status' => $f['status'] ?? null,
            'counts' => ProviderProfile::query()->selectRaw('verification_status, count(*) as n')->groupBy('verification_status')->pluck('n', 'verification_status'),
        ]);
    }

    public function store(Request $request, ProviderAdminService $providers): RedirectResponse
    {
        $providers->register($request->user(), $request->only(['name', 'email', 'provider_type', 'university', 'nim', 'skills']));

        return back()->with('status', 'Calon provider dicatat. Periksa datanya lalu setujui atau tolak.');
    }

    public function approve(Request $request, ProviderAdminService $providers, int $id): RedirectResponse
    {
        $providers->approve(ProviderProfile::findOrFail($id), $request->user());

        return back()->with('status', 'Provider disetujui. Tautan pembuatan password dikirim ke emailnya.');
    }

    public function reject(Request $request, ProviderAdminService $providers, int $id): RedirectResponse
    {
        $providers->reject(ProviderProfile::findOrFail($id), $request->user(), (string) $request->input('reason'));

        return back()->with('status', 'Calon provider ditolak.');
    }

    public function toggle(Request $request, AccountService $accounts, int $id): RedirectResponse
    {
        $profile = ProviderProfile::with('user')->findOrFail($id);
        if ($profile->verification_status !== VerificationStatus::Approved) {
            throw new BusinessRuleException('Hanya provider terverifikasi yang bisa diaktifkan atau dinonaktifkan.');
        }
        $accounts->setActive($profile->user, ! $profile->user->is_active, $request->user());

        return back()->with('status', 'Status akun provider diperbarui.');
    }
}
