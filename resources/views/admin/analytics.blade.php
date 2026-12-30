@php($f = fn ($n) => \App\Support\Rupiah::format($n))
<x-layouts.staff title="Laporan">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div><h1 class="text-3xl font-extrabold tracking-tight">Laporan</h1><p class="mt-1 text-muted">Hanya transaksi lunas yang dihitung; pesanan ditolak atau dibatalkan tidak masuk nilai transaksi.</p></div>
        <x-button :href="route('admin.analytics', ['periode' => $period, 'unduh' => 'csv'])" variant="ghost">Unduh CSV</x-button>
    </div>
    <div class="mt-4 flex flex-wrap gap-2">@foreach ($periods as $k => $l)<a class="chip" href="{{ route('admin.analytics', ['periode' => $k]) }}" @if ($period === (string) $k) aria-current="true" @endif>{{ $l }}</a>@endforeach</div>

    <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ([['Provider', $s['providers_total'].' total · '.$s['providers_active'].' aktif'], ['Jasa', $s['services_total'].' total · '.$s['services_published'].' terbit'], ['Pesanan', $s['orders_total'].' total · '.$s['orders_completed'].' selesai · '.$s['orders_cancelled'].' batal/tolak'], ['Pembayaran lunas', $s['payments_paid'].' pesanan'], ['Nilai transaksi', $f($s['gross'])], ['Total komisi', $f($s['commission'])], ['Pendapatan provider', $f($s['provider_net'])], ['Laporan layanan', $s['reports_total'].' masuk · '.$s['reports_open'].' terbuka']] as [$l, $v])
            <x-glass-card><small class="text-muted">{{ $l }}</small><p class="mt-1 text-lg font-extrabold tracking-tight">{{ $v }}</p></x-glass-card>
        @endforeach
    </div>

    <h2 class="mt-8 text-lg font-bold">Transaksi per kategori</h2>
    @if ($byCategory->isEmpty())
        <p class="panel mt-2 p-8 text-center text-muted">Belum ada transaksi pada periode ini.</p>
    @else
        <x-table class="mt-2">
            <thead><tr><th>Kategori</th><th class="text-right">Pesanan</th><th class="text-right">Nilai</th><th class="text-right">Komisi</th></tr></thead>
            <tbody>@foreach ($byCategory as $r)<tr><td>{{ $r['category'] }}</td><td class="text-right">{{ $r['orders'] }}</td><td class="text-right">{{ $f($r['gross']) }}</td><td class="text-right">{{ $f($r['commission']) }}</td></tr>@endforeach</tbody>
        </x-table>
    @endif
</x-layouts.staff>
