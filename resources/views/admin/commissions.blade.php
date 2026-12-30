@php($f = fn ($n) => \App\Support\Rupiah::format($n))
<x-layouts.staff title="Komisi">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div><h1 class="text-3xl font-extrabold tracking-tight">Komisi</h1><p class="mt-1 text-muted">Komisi = harga pesanan × 3%, dihitung saat pembayaran lunas dan tersimpan per pesanan.</p></div>
        <x-button :href="route('admin.commissions', ['periode' => $period, 'unduh' => 'csv'])" variant="ghost">Unduh CSV</x-button>
    </div>
    <div class="mt-4 flex flex-wrap gap-2">@foreach ($periods as $k => $l)<a class="chip" href="{{ route('admin.commissions', ['periode' => $k]) }}" @if ($period === (string) $k) aria-current="true" @endif>{{ $l }}</a>@endforeach</div>

    <div class="mt-5 grid gap-4 sm:grid-cols-3">
        <x-glass-card><small class="text-muted">Nilai transaksi</small><p class="text-2xl font-extrabold tracking-tight">{{ $f($summary['gross']) }}</p><p class="text-sm text-muted">{{ $summary['payments_paid'] }} pesanan lunas</p></x-glass-card>
        <x-glass-card strong><small class="text-muted">Total komisi</small><p class="text-2xl font-extrabold tracking-tight text-brand-ink">{{ $f($summary['commission']) }}</p></x-glass-card>
        <x-glass-card><small class="text-muted">Pendapatan provider</small><p class="text-2xl font-extrabold tracking-tight">{{ $f($summary['provider_net']) }}</p></x-glass-card>
    </div>

    @if ($rows->isEmpty())
        <p class="panel mt-6 p-8 text-center text-muted">Belum ada komisi pada periode ini.</p>
    @else
        <x-table class="mt-6">
            <thead><tr><th>Kode</th><th>Provider</th><th>Lunas</th><th class="text-right">Harga</th><th class="text-right">Komisi</th><th class="text-right">Provider</th></tr></thead>
            <tbody>@foreach ($rows as $c)<tr><td><a class="font-semibold text-brand-ink" href="{{ route('admin.orders.show', $c->order->order_code) }}">{{ $c->order->order_code }}</a></td><td>{{ $c->order->provider->display_name }}</td><td>{{ $c->recorded_at->translatedFormat('j M Y') }}</td><td class="text-right">{{ $f($c->order->price) }}</td><td class="text-right">{{ $f($c->commission_amount) }}</td><td class="text-right">{{ $f($c->provider_net_amount) }}</td></tr>@endforeach</tbody>
        </x-table>
        <div class="mt-4">{{ $rows->links() }}</div>
    @endif
</x-layouts.staff>
