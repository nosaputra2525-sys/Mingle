<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReportStatus;
use App\Http\Controllers\Controller;
use App\Models\ServiceReport;
use App\Services\ServiceReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ServiceReportController extends Controller
{
    public function index(Request $request): View
    {
        $f = $request->validate(['status' => ['nullable', 'in:open,pending,reviewing,resolved,rejected']]);
        $status = $f['status'] ?? 'open';

        return view('admin.reports', [
            'reports' => ServiceReport::query()->with('service.provider')
                ->when($status === 'open', fn ($q) => $q->whereIn('status', ['pending', 'reviewing']), fn ($q) => $q->where('status', $status))
                ->latest('id')->paginate(10)->withQueryString(),
            'status' => $status,
        ]);
    }

    public function handle(Request $request, ServiceReportService $reports, int $id): RedirectResponse
    {
        $data = $request->validate(['to' => ['required', 'in:reviewing,resolved,rejected'], 'note' => ['nullable', 'string', 'max:1000']]);

        $reports->handle(ServiceReport::findOrFail($id), $request->user(), ReportStatus::from($data['to']), (string) ($data['note'] ?? ''), $request->boolean('deactivate'));

        return back()->with('status', 'Laporan diperbarui.');
    }
}
