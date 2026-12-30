<?php

namespace App\Http\Controllers\Provider;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Commission;
use App\Support\Csv;
use App\Support\Rupiah;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Pendapatan dan laporan provider (FR-16, FR-17). Hanya komisi berstatus "recorded" (pesanan yang dibatalkan/ditolak = void tidak dihitung). */
class EarningsController extends Controller
{
    private const PERIODS = ['30' => '30 hari terakhir', 'bulan' => 'Bulan ini', '90' => '90 hari terakhir', 'semua' => 'Semua waktu'];

    public function __invoke(Request $request)
    {
        $f = $request->validate(['periode' => ['nullable', 'in:'.implode(',', array_keys(self::PERIODS))], 'unduh' => ['nullable', 'in:csv']]);
        $period = $f['periode'] ?? '30';
        $since = match ($period) {
            '30' => now()->subDays(30), '90' => now()->subDays(90), 'bulan' => now()->startOfMonth(), default => null,
        };

        $profile = $request->user()->providerProfile;
        $commissions = Commission::query()->where('status', 'recorded')
            ->whereHas('order', fn ($q) => $q->where('provider_id', $profile->id))
            ->when($since, fn ($q) => $q->where('recorded_at', '>=', $since));

        if (($f['unduh'] ?? null) === 'csv') {
            return Csv::download('pendapatan-mingle-'.$period.'.csv', ['Kode', 'Jasa', 'Tanggal lunas', 'Harga', 'Komisi', 'Pendapatan bersih'],
                (clone $commissions)->with('order')->orderBy('recorded_at')->cursor()->map(fn ($c) => [$c->order->order_code, $c->order->service_title, $c->recorded_at->format('Y-m-d H:i'), $c->order->price, $c->commission_amount, $c->provider_net_amount]));
        }

        $orders = $profile->orders()->when($since, fn ($q) => $q->where('created_at', '>=', $since));
        $net = (int) (clone $commissions)->sum('provider_net_amount');
        $fee = (int) (clone $commissions)->sum('commission_amount');

        return view('provider.earnings', [
            'periods' => self::PERIODS,
            'period' => $period,
            'summary' => [
                'orders' => (clone $orders)->count(),
                'completed' => (clone $orders)->where('status', OrderStatus::Selesai->value)->count(),
                'rejected' => (clone $orders)->whereIn('status', [OrderStatus::Ditolak->value, OrderStatus::Dibatalkan->value])->count(),
                'paid' => (clone $commissions)->count(),
                'gross' => $net + $fee,
                'commission' => $fee,
                'net' => $net,
            ],
            'rows' => (clone $commissions)->with('order')->latest('recorded_at')->paginate(15)->withQueryString(),
            'fmt' => fn (int $n) => Rupiah::format($n),
        ]);
    }
}
