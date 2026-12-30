<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReportRequest;
use App\Models\Service;
use App\Services\ServiceReportService;
use Illuminate\Http\RedirectResponse;

class ServiceReportController extends Controller
{
    public function store(ReportRequest $request, ServiceReportService $reports, string $slug): RedirectResponse
    {
        $service = Service::findPublishedBySlug($slug);
        $reports->report($service, $request->validated('reporter_name'), $request->validated('reason'), $request->validated('description'), (string) $request->ip());

        return redirect()->route('services.show', $service->slug)->with('status', 'Laporan terkirim. Admin akan meninjaunya.');
    }
}
