@php
    $max = max(1, max($series));
    $dates = array_keys($series);
    $f = fn ($n) => \App\Support\Rupiah::format($n);
@endphp
<x-layouts.staff title="Dashboard Overview">
    <div class="admin-page-heading"><div><span class="admin-eyebrow"><i></i> ADMIN WORKSPACE</span><h1>Dashboard Overview</h1><p>Pantau aktivitas, kualitas layanan, dan transaksi MINGLE.</p></div><span class="admin-date-chip">{{ now()->translatedFormat('l, j F Y') }}</span></div>

    <div class="admin-metrics-grid">
        <a href="{{ route('admin.providers', ['status' => 'approved']) }}" class="admin-metric-card hover:-translate-y-0.5 hover:shadow-md transition-all duration-200"><span class="admin-metric-head">Provider aktif <i class="metric-icon metric-purple"><x-icon name="users-three" /></i></span><strong>{{ $all['providers_active'] }}</strong><small>akun provider aktif</small><span class="admin-metric-link">Lihat provider <x-icon name="arrow-right" /></span></a>
        <a href="{{ route('admin.services', ['status' => 'published']) }}" class="admin-metric-card hover:-translate-y-0.5 hover:shadow-md transition-all duration-200"><span class="admin-metric-head">Jasa aktif <i class="metric-icon metric-green"><x-icon name="briefcase" /></i></span><strong>{{ $all['services_published'] }}</strong><small>jasa tampil di katalog</small><span class="admin-metric-link">Lihat jasa <x-icon name="arrow-right" /></span></a>
        <a href="{{ route('admin.services', ['status' => 'pending']) }}" class="admin-metric-card hover:-translate-y-0.5 hover:shadow-md transition-all duration-200"><span class="admin-metric-head">Menunggu moderasi <i class="metric-icon metric-amber"><x-icon name="clock-counter-clockwise" /></i></span><strong>{{ $all['services_pending'] }}</strong><small>jasa perlu ditinjau</small><span class="admin-metric-link">Tinjau antrean <x-icon name="arrow-right" /></span></a>
        <a href="{{ route('admin.reports', ['status' => 'open']) }}" class="admin-metric-card hover:-translate-y-0.5 hover:shadow-md transition-all duration-200"><span class="admin-metric-head">Laporan layanan <i class="metric-icon metric-red"><x-icon name="flag" /></i></span><strong>{{ $all['reports_open'] }}</strong><small>laporan belum selesai</small><span class="admin-metric-link">Tangani laporan <x-icon name="arrow-right" /></span></a>
        <a href="{{ route('admin.orders') }}" class="admin-metric-card hover:-translate-y-0.5 hover:shadow-md transition-all duration-200"><span class="admin-metric-head">Order bulan ini <i class="metric-icon metric-blue"><x-icon name="receipt" /></i></span><strong>{{ $month['orders_total'] }}</strong><small>{{ $month['orders_completed'] }} selesai · {{ $month['orders_cancelled'] }} batal/tolak</small><span class="admin-metric-link">Monitoring order <x-icon name="arrow-right" /></span></a>
        <a href="{{ route('admin.payments', ['status' => 'menunggu']) }}" class="admin-metric-card hover:-translate-y-0.5 hover:shadow-md transition-all duration-200"><span class="admin-metric-head">Verifikasi pembayaran <i class="metric-icon metric-teal"><x-icon name="credit-card" /></i></span><strong>{{ $all['payments_waiting'] }}</strong><small>konfirmasi transfer masuk</small><span class="admin-metric-link">Buka pembayaran <x-icon name="arrow-right" /></span></a>
        <a href="{{ route('admin.commissions') }}" class="admin-metric-card admin-metric-featured hover:-translate-y-0.5 hover:shadow-md transition-all duration-200"><span class="admin-metric-head">Komisi bulan ini · 3% <i class="metric-icon"><x-icon name="coins" /></i></span><strong>{{ $f($month['commission']) }}</strong><small>Transaksi kotor {{ $f($month['gross']) }}</small><span class="admin-metric-link">Lihat laporan komisi <x-icon name="arrow-right" /></span></a>
    </div>

    <div class="admin-overview-grid">
        <section class="admin-panel"><div class="admin-section-title"><div><span class="admin-section-kicker">PERFORMA TRANSAKSI</span><h2>Nilai transaksi 14 hari terakhir</h2></div><a href="{{ route('admin.analytics') }}">Lihat laporan <x-icon name="arrow-right" /></a></div>
            <svg viewBox="0 0 560 140" class="admin-chart mt-3 w-full text-brand-ink" role="img" aria-label="Grafik nilai transaksi 14 hari terakhir">
                @foreach (array_values($series) as $i => $v)
                    @php($h = (int) round(($v / $max) * 110))
                    <rect x="{{ $i * 40 + 6 }}" y="{{ 120 - max($h, 2) }}" width="28" height="{{ max($h, 2) }}" rx="6" fill="currentColor" opacity="{{ $v ? '.85' : '.2' }}"><title>{{ $dates[$i] }}: {{ $f($v) }}</title></rect>
                    <text x="{{ $i * 40 + 20 }}" y="136" text-anchor="middle" font-size="9" fill="currentColor" opacity=".6">{{ substr($dates[$i], 8) }}</text>
                @endforeach
            </svg>
        </section>
        <section class="admin-panel admin-followup-panel"><div class="admin-section-title"><div><span class="admin-section-kicker">ANTREAN KERJA</span><h2>Perlu ditindaklanjuti</h2></div></div>
            @foreach ([['admin.providers', 'Provider menunggu validasi', $all['providers_pending']], ['admin.services', 'Jasa menunggu moderasi', $all['services_pending']], ['admin.reports', 'Laporan layanan terbuka', $all['reports_open']], ['admin.payments', 'Pembayaran menunggu verifikasi', $all['payments_waiting']], ['admin.complaints', 'Komplain terbuka', $all['complaints_open']]] as [$r, $label, $n])
                <a class="admin-followup-row" href="{{ route($r) }}"><span>{{ $label }}</span><b @class(['has-count' => $n])>{{ $n }} <x-icon name="arrow-right" /></b></a>
            @endforeach
        </section>
    </div>

    <section class="admin-panel admin-recent-orders"><div class="admin-section-title"><div><span class="admin-section-kicker">AKTIVITAS TERBARU</span><h2>Pesanan terbaru</h2></div><a href="{{ route('admin.orders') }}">Semua pesanan <x-icon name="arrow-right" /></a></div>
        <x-table class="admin-table"><thead><tr><th>Kode</th><th>Jasa</th><th>Status</th><th class="text-right">Total</th></tr></thead><tbody>
            @forelse ($recent as $o)
                <tr><td><a class="font-semibold text-brand-ink" href="{{ route('admin.orders.show', $o->order_code) }}">{{ $o->order_code }}</a></td><td>{{ $o->service_title }}<br><small class="text-muted">{{ $o->customer_name }}</small></td><td><x-badge :tone="$o->status->tone()">{{ $o->status->label() }}</x-badge> <x-badge :tone="$o->payment->status->tone()">{{ $o->payment->status->label() }}</x-badge></td><td class="text-right">{{ $f($o->price) }}</td></tr>
            @empty
                <tr><td colspan="4" class="text-center text-muted">Belum ada pesanan.</td></tr>
            @endforelse
        </tbody></x-table>
    </section>
</x-layouts.staff>
