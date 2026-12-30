<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ReportingService;
use App\Support\Csv;
use Illuminate\Http\Request;

class AnalyticsController extends Controller
{
    public function __invoke(Request $request, ReportingService $reports)
    {
        $f = $request->validate(['periode' => ['nullable', 'in:'.implode(',', array_keys(ReportingService::PERIODS))], 'unduh' => ['nullable', 'in:csv']]);
        $period = $f['periode'] ?? '30';
        $since = ReportingService::since($period);

        if (($f['unduh'] ?? null) === 'csv') {
            return Csv::download("laporan-mingle-{$period}.csv", ['Kode', 'Jasa', 'Provider', 'Tanggal lunas', 'Harga', 'Komisi', 'Pendapatan provider'], $reports->rows($since));
        }

        return view('admin.analytics', ['periods' => ReportingService::PERIODS, 'period' => $period, 's' => $reports->summary($since), 'byCategory' => $reports->byCategory($since)]);
    }
}
