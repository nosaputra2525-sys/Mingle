<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Commission;
use App\Services\ReportingService;
use App\Support\Csv;
use Illuminate\Http\Request;

class CommissionController extends Controller
{
    public function __invoke(Request $request, ReportingService $reports)
    {
        $f = $request->validate(['periode' => ['nullable', 'in:'.implode(',', array_keys(ReportingService::PERIODS))], 'unduh' => ['nullable', 'in:csv']]);
        $period = $f['periode'] ?? '30';
        $since = ReportingService::since($period);

        if (($f['unduh'] ?? null) === 'csv') {
            return Csv::download("komisi-mingle-{$period}.csv", ['Kode', 'Jasa', 'Provider', 'Tanggal lunas', 'Harga', 'Komisi', 'Pendapatan provider'], $reports->rows($since));
        }

        return view('admin.commissions', [
            'periods' => ReportingService::PERIODS, 'period' => $period, 'summary' => $reports->summary($since),
            'rows' => Commission::query()->where('status', 'recorded')->when($since, fn ($q) => $q->where('recorded_at', '>=', $since))->with('order.provider')->latest('recorded_at')->paginate(15)->withQueryString(),
        ]);
    }
}
