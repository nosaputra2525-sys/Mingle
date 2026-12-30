<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ServiceStatus;
use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Services\PolicyScreen;
use App\Services\ServiceModerationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ServiceController extends Controller
{
    public function __construct(private ServiceModerationService $moderation) {}

    public function index(Request $request): View
    {
        $f = $request->validate(['status' => ['nullable', 'in:'.implode(',', array_column(ServiceStatus::cases(), 'value'))]]);
        $status = $f['status'] ?? 'pending';

        $services = Service::query()->with(['provider', 'category', 'moderator'])->where('status', $status)->latest('id')->paginate(10)->withQueryString();

        return view('admin.services', [
            'services' => $services,
            'status' => $status,
            'counts' => Service::query()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
            'flags' => $services->getCollection()->mapWithKeys(fn ($s) => [$s->id => PolicyScreen::flags($s->title, $s->description)]),
        ]);
    }

    public function approve(Request $request, int $id): RedirectResponse
    {
        $this->moderation->approve(Service::findOrFail($id), $request->user(), $request->boolean('ack'));

        return back()->with('status', 'Jasa disetujui dan tampil di katalog.');
    }

    public function revision(Request $request, int $id): RedirectResponse
    {
        $this->moderation->requestRevision(Service::findOrFail($id), $request->user(), (string) $request->input('reason'));

        return back()->with('status', 'Permintaan perbaikan dikirim ke provider.');
    }

    public function reject(Request $request, int $id): RedirectResponse
    {
        $this->moderation->reject(Service::findOrFail($id), $request->user(), (string) $request->input('reason'));

        return back()->with('status', 'Jasa ditolak.');
    }

    public function deactivate(Request $request, int $id): RedirectResponse
    {
        $this->moderation->deactivate(Service::findOrFail($id), $request->user(), (string) $request->input('reason'));

        return back()->with('status', 'Jasa dinonaktifkan dan hilang dari katalog.');
    }

    public function reactivate(Request $request, int $id): RedirectResponse
    {
        $this->moderation->reactivate(Service::findOrFail($id), $request->user());

        return back()->with('status', 'Jasa diaktifkan kembali.');
    }
}
