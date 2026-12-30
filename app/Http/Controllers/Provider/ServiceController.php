<?php

namespace App\Http\Controllers\Provider;

use App\Enums\ServiceStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\ServiceFormRequest;
use App\Models\Category;
use App\Models\Service;
use App\Services\ServiceModerationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ServiceController extends Controller
{
    public function __construct(private ServiceModerationService $moderation) {}

    public function index(Request $request): View
    {
        $services = $request->user()->providerProfile->services()->with('category')->withCount(['orders as open_orders_count' => fn ($q) => $q->whereIn('status', ['menunggu', 'diterima', 'dikerjakan'])])->latest('id')->get();

        return view('provider.services.index', compact('services'));
    }

    public function create(): View
    {
        return view('provider.services.form', ['service' => new Service(['unit' => 'paket', 'estimated_days' => 3]), 'categories' => Category::active()->get()]);
    }

    public function store(ServiceFormRequest $request): RedirectResponse
    {
        $this->moderation->submit($request->user(), $request->validated());

        return redirect()->route('provider.services.index')->with('status', 'Jasa diajukan. Admin akan memeriksanya sebelum tampil di katalog.');
    }

    public function edit(Request $request, int $id): View
    {
        $service = $this->mine($request, $id);
        abort_unless(in_array($service->status, [ServiceStatus::Pending, ServiceStatus::Revision, ServiceStatus::Published, ServiceStatus::Inactive], true), 403);

        return view('provider.services.form', ['service' => $service, 'categories' => Category::active()->get()]);
    }

    public function update(ServiceFormRequest $request, int $id): RedirectResponse
    {
        $service = $this->moderation->update($this->mine($request, $id), $request->user(), $request->validated());

        return redirect()->route('provider.services.index')->with('status', $service->status === ServiceStatus::Pending ? 'Perubahan disimpan. Jasa menunggu moderasi ulang.' : 'Perubahan disimpan.');
    }

    public function toggle(Request $request, int $id): RedirectResponse
    {
        $this->moderation->toggleByProvider($this->mine($request, $id), $request->user());

        return back()->with('status', 'Status jasa diperbarui.');
    }

    public function resubmit(Request $request, int $id): RedirectResponse
    {
        $this->moderation->resubmit($this->mine($request, $id), $request->user());

        return back()->with('status', 'Jasa diajukan ulang untuk moderasi.');
    }

    public function archive(Request $request, int $id): RedirectResponse
    {
        $this->moderation->archive($this->mine($request, $id), $request->user());

        return back()->with('status', 'Jasa diarsipkan.');
    }

    /** Hanya jasa milik provider yang login; milik orang lain menghasilkan 404 (bukan 403) agar ID tidak bisa ditebak. */
    private function mine(Request $request, int $id): Service
    {
        return $request->user()->providerProfile->services()->findOrFail($id);
    }
}
