@php
    $max = max(1, max($series));
    $dates = array_keys($series);
    $f = fn ($n) => \App\Support\Rupiah::format($n);
@endphp
<x-layouts.staff title="Dashboard">
    <h1 class="text-3xl font-extrabold tracking-tight">Dashboard Admin</h1>
    <p class="mt-1 text-muted">Ringkasan aktivitas MINGLE.</p>

    <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-glass-card><small class="text-muted">Provider aktif</small><p class="text-3xl font-extrabold tracking-tight" data-count="{{ $all['providers_active'] }}">{{ $all['providers_active'] }}</p><p class="text-sm text-muted">{{ $all['providers_pending'] }} menunggu validasi</p></x-glass-card>
        <x-glass-card><small class="text-muted">Jasa terbit</small><p class="text-3xl font-extrabold tracking-tight" data-count="{{ $all['services_published'] }}">{{ $all['services_published'] }}</p><p class="text-sm text-muted">{{ $all['services_pending'] }} menunggu moderasi</p></x-glass-card>
        <x-glass-card><small class="text-muted">Pesanan bulan ini</small><p class="text-3xl font-extrabold tracking-tight" data-count="{{ $month['orders_total'] }}">{{ $month['orders_total'] }}</p><p class="text-sm text-muted">{{ $month['orders_completed'] }} selesai · {{ $month['orders_cancelled'] }} batal/tolak</p></x-glass-card>
        <x-glass-card strong><small class="text-muted">Komisi bulan ini (3%)</small><p class="text-3xl font-extrabold tracking-tight text-brand-ink" data-count="{{ $month['commission'] }}" data-format="rupiah">{{ $f($month['commission']) }}</p><p class="text-sm text-muted">Transaksi {{ $f($month['gross']) }}</p></x-glass-card>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-[1.4fr_1fr]">
        <x-glass-card strong>
            <h2 class="text-lg font-bold">Nilai transaksi 14 hari terakhir</h2>
            <svg viewBox="0 0 560 140" class="mt-3 w-full text-brand-ink" role="img" aria-label="Grafik nilai transaksi 14 hari terakhir">
                @foreach (array_values($series) as $i => $v)
                    @php($h = (int) round(($v / $max) * 110))
                    <rect x="{{ $i * 40 + 6 }}" y="{{ 120 - max($h, 2) }}" width="28" height="{{ max($h, 2) }}" rx="6" fill="currentColor" opacity="{{ $v ? '.85' : '.2' }}"><title>{{ $dates[$i] }}: {{ $f($v) }}</title></rect>
                    <text x="{{ $i * 40 + 20 }}" y="136" text-anchor="middle" font-size="9" fill="currentColor" opacity=".6">{{ substr($dates[$i], 8) }}</text>
                @endforeach
            </svg>
        </x-glass-card>

        <div class="panel divide-y divide-line">
            <h2 class="p-4 text-lg font-bold">Perlu ditindaklanjuti</h2>
            @foreach ([['admin.providers', 'Provider menunggu validasi', $all['providers_pending']], ['admin.services', 'Jasa menunggu moderasi', $all['services_pending']], ['admin.reports', 'Laporan layanan terbuka', $all['reports_open']], ['admin.payments', 'Pembayaran menunggu verifikasi', $all['payments_waiting']], ['admin.complaints', 'Komplain terbuka', $all['complaints_open']]] as [$r, $label, $n])
                <a class="flex items-center justify-between gap-3 p-4 hover:bg-brand-soft" href="{{ route($r) }}"><span>{{ $label }}</span><b class="{{ $n ? 'text-brand-ink' : 'text-muted' }}">{{ $n }}</b></a>
            @endforeach
        </div>
    </div>

    <h2 class="mt-8 text-lg font-bold">Pesanan terbaru</h2>
    <x-table class="mt-2">
        <thead><tr><th>Kode</th><th>Jasa</th><th>Status</th><th class="text-right">Total</th></tr></thead>
        <tbody>
            @forelse ($recent as $o)
                <tr><td><a class="font-semibold text-brand-ink" href="{{ route('admin.orders.show', $o->order_code) }}">{{ $o->order_code }}</a></td><td>{{ $o->service_title }}<br><small class="text-muted">{{ $o->customer_name }}</small></td><td><x-badge :tone="$o->status->tone()">{{ $o->status->label() }}</x-badge> <x-badge :tone="$o->payment->status->tone()">{{ $o->payment->status->label() }}</x-badge></td><td class="text-right">{{ $f($o->price) }}</td></tr>
            @empty
                <tr><td colspan="4" class="text-center text-muted">Belum ada pesanan.</td></tr>
            @endforelse
        </tbody>
    </x-table>
</x-layouts.staff>
