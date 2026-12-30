<x-layouts.provider title="Dashboard Ringkasan">
    <div class="provider-page-heading" data-state-enter>
        <div><div class="provider-eyebrow"><span class="provider-eyebrow-dot"></span> WORKSPACE PROVIDER</div><h1>Selamat datang, {{ $profile->display_name }} <x-icon name="sparkle" /></h1><p>Ini ringkasan aktivitas dan performa jasamu hari ini.</p></div>
        <a class="provider-button provider-button-primary hover:-translate-y-0.5 hover:shadow-md transition-all duration-200" href="{{ route('provider.services.create') }}"><x-icon name="plus" /> Buat jasa baru</a>
    </div>

    <div class="provider-stats-grid" data-state-enter>
        <article class="provider-stat-card hover:-translate-y-0.5 hover:shadow-md transition-all duration-200"><div class="provider-stat-top"><span>Total pesanan</span><span class="provider-stat-icon stat-violet"><x-icon name="receipt" /></span></div><strong>{{ $profile->orders()->count() }}</strong><small>Sepanjang waktu</small><span class="provider-stat-foot">{{ $activeOrders }} sedang berjalan <x-icon name="arrow-square-out" /></span></article>
        <article class="provider-stat-card hover:-translate-y-0.5 hover:shadow-md transition-all duration-200"><div class="provider-stat-top"><span>Pesanan selesai</span><span class="provider-stat-icon stat-mint"><x-icon name="check" /></span></div><strong>{{ $completed }}</strong><small>Pesanan berhasil diselesaikan</small><span class="provider-stat-foot">{{ $readyToAccept }} siap diterima <x-icon name="arrow-square-out" /></span></article>
        <article class="provider-stat-card provider-stat-featured hover:-translate-y-0.5 hover:shadow-md transition-all duration-200"><div class="provider-stat-top"><span>Pendapatan bersih bulan ini</span><span class="provider-stat-icon stat-lilac"><x-icon name="coins" /></span></div><strong>{{ \App\Support\Rupiah::format($netMonth) }}</strong><small>Total pendapatan {{ \App\Support\Rupiah::format($netTotal) }}</small><a href="{{ route('provider.earnings') }}" class="provider-stat-foot">Lihat laporan <x-icon name="arrow-right" /></a></article>
        <article class="provider-stat-card hover:-translate-y-0.5 hover:shadow-md transition-all duration-200"><div class="provider-stat-top"><span>Rating rata-rata</span><span class="provider-stat-icon stat-amber"><x-icon name="star" /></span></div><strong>{{ $ratingCount ? number_format($rating, 1, ',', '') : '—' }}<em>/ 5</em></strong><small>{{ $ratingCount }} ulasan dari customer</small><span class="provider-stat-foot provider-stars">@if ($ratingCount) @for ($star = 0; $star < (int) round($rating); $star++)<x-icon name="star" />@endfor @else Belum ada rating @endif</span></article>
    </div>

    <div class="provider-dashboard-grid">
        <section class="provider-panel provider-orders-panel">
            <div class="provider-section-heading"><div><span class="provider-section-kicker">AKTIVITAS</span><h2>Pesanan terbaru</h2></div><a href="{{ route('provider.orders.index') }}" class="provider-text-link">Lihat semua <x-icon name="arrow-right" /></a></div>
            @if ($recentOrders->isEmpty())
                <div class="provider-empty-state" data-ui-state="empty"><span class="provider-empty-icon"><x-icon name="receipt" /></span><b>Belum ada pesanan masuk</b><p>Pesanan baru akan muncul di sini. Pastikan jasa dan profilmu sudah lengkap.</p><a href="{{ route('provider.services.create') }}" class="provider-button provider-button-quiet"><x-icon name="plus" /> Tambahkan jasa pertama</a></div>
            @else
                <div class="provider-table-wrap"><table class="provider-dashboard-table"><thead><tr><th>PELANGGAN & JASA</th><th>STATUS</th><th class="text-right">NILAI</th></tr></thead><tbody>
                    @foreach ($recentOrders as $o)
                        <tr><td><a href="{{ route('provider.orders.show', $o->order_code) }}" class="provider-order-name">{{ $o->service_title }}</a><span class="provider-order-meta">{{ $o->customer_name }} · {{ $o->order_code }}</span></td><td><x-badge :tone="$o->status->tone()">{{ $o->status->label() }}</x-badge></td><td class="provider-order-price">{{ \App\Support\Rupiah::format($o->price) }}</td></tr>
                    @endforeach
                </tbody></table></div>
            @endif
        </section>
        <aside class="provider-dashboard-side">
            <section class="provider-panel provider-service-panel"><div class="provider-section-heading"><div><span class="provider-section-kicker">KATALOG</span><h2>Status jasa</h2></div><a href="{{ route('provider.services.index') }}" class="provider-icon-link" aria-label="Kelola jasa"><x-icon name="arrow-square-out" /></a></div>
                @php $allServices = max(1, $services->count()); @endphp
                @forelse ($services as $s)
                    <div class="provider-service-row"><span class="provider-service-dot service-{{ $s->status->value }}"></span><span class="provider-service-title">{{ $s->title }}</span><x-badge :tone="$s->status->tone()">{{ $s->status->label() }}</x-badge></div>
                    @if (in_array($s->status, [\App\Enums\ServiceStatus::Revision, \App\Enums\ServiceStatus::Rejected], true) && $s->rejection_reason)<p class="provider-admin-note">Catatan Admin: {{ $s->rejection_reason }}</p>@endif
                @empty
                    <div class="provider-empty-compact" data-ui-state="empty"><span><x-icon name="briefcase" /></span><p>Belum ada jasa yang diajukan.</p><a href="{{ route('provider.services.create') }}">Buat jasa pertama <x-icon name="arrow-right" /></a></div>
                @endforelse
                @if ($services->isNotEmpty())<a href="{{ route('provider.services.create') }}" class="provider-add-link"><x-icon name="plus" /> Ajukan jasa baru</a>@endif
            </section>
            <section class="provider-insight-card"><div class="provider-insight-orb"><x-icon name="sparkle" /></div><span class="provider-section-kicker">TIPS MINGLE</span><h3>Portofolio yang kuat menarik lebih banyak pelanggan.</h3><p>Tambahkan karya terbaikmu agar customer semakin yakin memilih jasamu.</p><a href="{{ route('provider.portfolio') }}">Lengkapi portofolio <x-icon name="arrow-right" /></a></section>
        </aside>
    </div>

    @if ($recentReviews->isNotEmpty())
        <section class="provider-panel provider-reviews-panel"><div class="provider-section-heading"><div><span class="provider-section-kicker">DARI CUSTOMER</span><h2>Ulasan terbaru</h2></div></div><div class="provider-review-grid">@foreach ($recentReviews as $r)<article class="provider-review"><div class="provider-review-stars">@for ($star = 0; $star < $r->rating; $star++)<x-icon name="star" />@endfor</div><p>{{ $r->comment ?: 'Customer memberikan rating untuk jasamu.' }}</p><b>{{ \Illuminate\Support\Str::before($r->order->customer_name, ' ') }}</b></article>@endforeach</div></section>
    @endif
</x-layouts.provider>
