<x-layouts.provider title="Dashboard">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-3xl font-extrabold tracking-tight">Halo, {{ $profile->display_name }}!</h1>
            <p class="mt-1 text-muted">Ringkasan aktivitas jasamu.</p>
        </div>
        <x-button :href="route('provider.services.create')">+ Tambah Jasa Baru</x-button>
    </div>

    <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-glass-card><small class="text-muted">Pesanan aktif</small><p class="text-3xl font-extrabold tracking-tight" data-count="{{ $activeOrders }}">{{ $activeOrders }}</p><p class="text-sm text-muted">{{ $readyToAccept }} siap diterima · {{ $awaitingPayment }} menunggu pembayaran</p></x-glass-card>
        <x-glass-card strong><small class="text-muted">Pendapatan bersih bulan ini</small><p class="text-3xl font-extrabold tracking-tight text-brand-ink" data-count="{{ $netMonth }}" data-format="rupiah">{{ \App\Support\Rupiah::format($netMonth) }}</p><p class="text-sm text-muted">Total {{ \App\Support\Rupiah::format($netTotal) }}</p></x-glass-card>
        <x-glass-card><small class="text-muted">Rating</small><p class="text-3xl font-extrabold tracking-tight">{{ $ratingCount ? number_format($rating, 1, ',', '') : '—' }}</p><p class="text-sm text-muted">dari {{ $ratingCount }} ulasan</p></x-glass-card>
        <x-glass-card><small class="text-muted">Pesanan selesai</small><p class="text-3xl font-extrabold tracking-tight" data-count="{{ $completed }}">{{ $completed }}</p><p class="text-sm text-muted">{{ $serviceCounts['published'] ?? 0 }} jasa terbit · {{ $serviceCounts['pending'] ?? 0 }} menunggu moderasi</p></x-glass-card>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-[1.4fr_1fr]">
        <section>
            <div class="flex items-end justify-between"><h2 class="text-lg font-bold">Pesanan terbaru</h2><a class="text-sm font-semibold text-brand-ink" href="{{ route('provider.orders.index') }}">Lihat semua</a></div>
            @if ($recentOrders->isEmpty())
                <p class="panel mt-2 p-6 text-center text-muted">Belum ada pesanan masuk.</p>
            @else
                <x-table class="mt-2">
                    <thead><tr><th>Pesanan</th><th>Status</th><th class="text-right">Total</th></tr></thead>
                    <tbody>
                        @foreach ($recentOrders as $o)
                            <tr>
                                <td><a class="font-semibold text-brand-ink" href="{{ route('provider.orders.show', $o->order_code) }}">{{ $o->service_title }}</a><br><small class="text-muted">{{ $o->customer_name }} · {{ $o->order_code }}</small></td>
                                <td><x-badge :tone="$o->status->tone()">{{ $o->status->label() }}</x-badge> <x-badge :tone="$o->payment->status->tone()">{{ $o->payment->status->label() }}</x-badge></td>
                                <td class="text-right">{{ \App\Support\Rupiah::format($o->price) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
            @endif
        </section>

        <section class="space-y-6">
            <div>
                <div class="flex items-end justify-between"><h2 class="text-lg font-bold">Jasa saya</h2><a class="text-sm font-semibold text-brand-ink" href="{{ route('provider.services.index') }}">Kelola</a></div>
                <div class="panel mt-2 divide-y divide-line">
                    @forelse ($services as $s)
                        <div class="flex items-center justify-between gap-3 p-3"><span class="text-sm font-semibold">{{ $s->title }}</span><x-badge :tone="$s->status->tone()">{{ $s->status->label() }}</x-badge></div>
                    @empty
                        <p class="p-4 text-center text-muted">Belum ada jasa.</p>
                    @endforelse
                </div>
            </div>
            <div>
                <h2 class="text-lg font-bold">Ulasan terbaru</h2>
                <div class="panel mt-2 divide-y divide-line">
                    @forelse ($recentReviews as $r)
                        <div class="p-3 text-sm"><b>{{ \Illuminate\Support\Str::before($r->order->customer_name, ' ') }}</b> <span class="text-brand-ink">{{ str_repeat('★', $r->rating) }}</span>@if ($r->comment)<p>{{ $r->comment }}</p>@endif</div>
                    @empty
                        <p class="p-4 text-center text-muted">Belum ada ulasan.</p>
                    @endforelse
                </div>
            </div>
        </section>
    </div>
</x-layouts.provider>
