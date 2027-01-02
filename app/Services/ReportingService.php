<?php

namespace App\Services;

use App\Enums\ComplaintStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ReportStatus;
use App\Enums\VerificationStatus;
use App\Models\Commission;
use App\Models\Complaint;
use App\Models\Order;
use App\Models\Payment;
use App\Models\ProviderProfile;
use App\Models\Service;
use App\Models\ServiceReport;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/** Angka laporan Admin (FR-28, SRS 13.3). Hanya komisi berstatus "recorded" yang dihitung sebagai transaksi sah. */
class ReportingService
{
    public const PERIODS = ['30' => '30 hari terakhir', 'bulan' => 'Bulan ini', '90' => '90 hari terakhir', 'semua' => 'Semua waktu'];

    public static function since(string $period): ?CarbonInterface
    {
        return match ($period) {
            '30' => now()->subDays(30), '90' => now()->subDays(90), 'bulan' => now()->startOfMonth(), default => null,
        };
    }

    private function commissions(?CarbonInterface $since)
    {
        return Commission::query()->where('status', 'recorded')->when($since, fn ($q) => $q->where('recorded_at', '>=', $since));
    }

    /** @return array<string,int> */
    public function summary(?CarbonInterface $since = null): array
    {
        $orders = Order::query()->when($since, fn ($q) => $q->where('created_at', '>=', $since));
        $net = (int) $this->commissions($since)->sum('provider_net_amount');
        $fee = (int) $this->commissions($since)->sum('commission_amount');

        return [
            'providers_total' => ProviderProfile::count(),
            'providers_active' => ProviderProfile::query()->where('verification_status', VerificationStatus::Approved->value)->whereHas('user', fn ($u) => $u->where('is_active', true))->count(),
            'providers_pending' => ProviderProfile::query()->where('verification_status', VerificationStatus::Pending->value)->count(),
            'services_total' => Service::count(),
            'services_published' => Service::published()->count(),
            'services_pending' => Service::query()->where('status', 'pending')->count(),
            'orders_total' => (clone $orders)->count(),
            'orders_completed' => (clone $orders)->where('status', OrderStatus::Selesai->value)->count(),
            'orders_cancelled' => (clone $orders)->whereIn('status', [OrderStatus::Ditolak->value, OrderStatus::Dibatalkan->value])->count(),
            'payments_paid' => $this->commissions($since)->count(),
            'payments_waiting' => Payment::query()->where('status', PaymentStatus::Pending->value)->whereNotNull('claimed_at')->count(),
            'gross' => $net + $fee,
            'commission' => $fee,
            'provider_net' => $net,
            'reports_total' => ServiceReport::query()->when($since, fn ($q) => $q->where('created_at', '>=', $since))->count(),
            'reports_open' => ServiceReport::query()->whereIn('status', [ReportStatus::Pending->value, ReportStatus::Reviewing->value])->count(),
            'complaints_open' => Complaint::query()->whereIn('status', [ComplaintStatus::Baru->value, ComplaintStatus::Diproses->value])->count(),
        ];
    }

    /** @return Collection<int, array{category:string, orders:int, gross:int, commission:int}> */
    public function byCategory(?CarbonInterface $since = null): Collection
    {
        return $this->commissions($since)->with(['order.service' => fn ($q) => $q->withTrashed()->with('category')])->get()
            ->groupBy(fn ($c) => $c->order?->service?->category?->name ?? 'Tanpa kategori')
            ->map(fn ($rows, $name) => ['category' => $name, 'orders' => $rows->count(), 'gross' => $rows->sum(fn ($c) => $c->commission_amount + $c->provider_net_amount), 'commission' => $rows->sum('commission_amount')])
            ->sortByDesc('gross')->values();
    }

    /** @return array<string,int> tanggal => nilai transaksi, untuk $days hari terakhir (hari tanpa transaksi bernilai 0) */
    public function daily(int $days = 14): array
    {
        $series = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $series[now()->subDays($i)->format('Y-m-d')] = 0;
        }
        $this->commissions(now()->subDays($days - 1)->startOfDay())->get(['recorded_at', 'commission_amount', 'provider_net_amount'])
            ->each(function ($c) use (&$series) {
                $d = $c->recorded_at->format('Y-m-d');
                if (isset($series[$d])) {
                    $series[$d] += $c->commission_amount + $c->provider_net_amount;
                }
            });

        return $series;
    }

    public function rows(?CarbonInterface $since = null): iterable
    {
        return $this->commissions($since)->with(['order.provider' => fn ($q) => $q->withTrashed()])->orderBy('id')->lazyById(200)->map(fn ($c) => [
            $c->order?->order_code ?? '-', $c->order?->service_title ?? '-', $c->order?->provider?->display_name ?? 'Provider terhapus', $c->recorded_at->format('Y-m-d H:i'),
            $c->order?->price ?? 0, $c->commission_amount, $c->provider_net_amount,
        ]);
    }
}
