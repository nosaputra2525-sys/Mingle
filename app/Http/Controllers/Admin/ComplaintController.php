<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ComplaintStatus;
use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Services\ComplaintService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ComplaintController extends Controller
{
    public function index(Request $request): View
    {
        $f = $request->validate(['status' => ['nullable', 'in:open,baru,diproses,selesai']]);
        $status = $f['status'] ?? 'open';

        return view('admin.complaints', [
            'complaints' => Complaint::query()->with(['order.provider', 'handler'])
                ->when($status === 'open', fn ($q) => $q->whereIn('status', ['baru', 'diproses']), fn ($q) => $q->where('status', $status))
                ->latest('id')->paginate(10)->withQueryString(),
            'status' => $status,
        ]);
    }

    public function handle(Request $request, ComplaintService $complaints, int $id): RedirectResponse
    {
        $data = $request->validate(['to' => ['required', 'in:diproses,selesai'], 'note' => ['required', 'string', 'max:1000']]);
        $complaints->handle(Complaint::findOrFail($id), $request->user(), ComplaintStatus::from($data['to']), $data['note']);

        return back()->with('status', 'Komplain diperbarui.');
    }
}
