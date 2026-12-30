<x-layouts.provider title="Pendapatan">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div><h1 class="text-3xl font-extrabold tracking-tight">Pendapatan &amp; Laporan</h1><p class="mt-1 text-muted">Komisi MINGLE 3%; kamu menerima 97% dari harga jasa.</p></div>
        <x-button :href="route('provider.earnings', ['periode' => $period, 'unduh' => 'csv'])" variant="ghost">Unduh CSV</x-button>
    </div>

    <div class="mt-4 flex flex-wrap gap-2" aria-label="Periode">
        @foreach ($periods as $key => $label)
            <a class="chip" href="{{ route('provider.earnings', ['periode' => $key]) }}" @if ($period === (string) $key) aria-current="true" @endif>{{ $label }}</a>
        @endforeach
    </div>

    <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-glass-card><small class="text-muted">Nilai transaksi</small><p class="text-2xl font-extrabold tracking-tight" data-count="{{ $summary['gross'] }}" data-format="rupiah">{{ $fmt($summary['gross']) }}</p><p class="text-sm text-muted">{{ $summary['paid'] }} pesanan lunas</p></x-glass-card>
        <x-glass-card><small class="text-muted">Komisi MINGLE</small><p class="text-2xl font-extrabold tracking-tight">{{ $fmt($summary['commission']) }}</p></x-glass-card>
        <x-glass-card strong><small class="text-muted">Pendapatan bersih</small><p class="text-2xl font-extrabold tracking-tight text-brand-ink" data-count="{{ $summary['net'] }}" data-format="rupiah">{{ $fmt($summary['net']) }}</p></x-glass-card>
        <x-glass-card><small class="text-muted">Pesanan pada periode</small><p class="text-2xl font-extrabold tracking-tight">{{ $summary['orders'] }}</p><p class="text-sm text-muted">{{ $summary['completed'] }} selesai · {{ $summary['rejected'] }} ditolak/batal</p></x-glass-card>
    </div>

    @if ($rows->isEmpty())
        <div class="panel mt-6 p-10 text-center"><b class="text-lg">Belum ada pendapatan pada periode ini</b></div>
    @else
        <x-table class="mt-6">
            <thead><tr><th>Kode</th><th>Jasa</th><th>Lunas</th><th class="text-right">Harga</th><th class="text-right">Komisi</th><th class="text-right">Bersih</th></tr></thead>
            <tbody>
                @foreach ($rows as $c)
                    <tr>
                        <td class="font-semibold">{{ $c->order->order_code }}</td>
                        <td>{{ $c->order->service_title }}</td>
                        <td>{{ $c->recorded_at->translatedFormat('j M Y') }}</td>
                        <td class="text-right">{{ $fmt($c->order->price) }}</td>
                        <td class="text-right">{{ $fmt($c->commission_amount) }}</td>
                        <td class="text-right font-bold">{{ $fmt($c->provider_net_amount) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </x-table>
        <div class="mt-4">{{ $rows->links() }}</div>
    @endif
</x-layouts.provider>
