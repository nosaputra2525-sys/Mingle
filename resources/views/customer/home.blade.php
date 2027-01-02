<x-layouts.public title="Akun saya">
    <div class="ph flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-3xl font-extrabold tracking-tight">Halo, {{ auth()->user()->name }}!</h1>
            <p class="mt-1 text-muted">Semua pesananmu yang terhubung ke akun ini.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <x-button :href="route('catalog')">Jelajahi Katalog</x-button>
            <x-button :href="route('account.settings')" variant="ghost">Pengaturan Akun</x-button>
            <form method="POST" action="{{ route('logout') }}">@csrf<x-button type="submit" variant="ghost">Keluar</x-button></form>
        </div>
    </div>

    @if ($orders->isEmpty())
        <div class="panel mt-6 p-10 text-center">
            <b class="text-lg">Belum ada pesanan</b>
            <p class="mt-1 text-muted">Pesanan yang kamu buat saat login muncul di sini. Pesanan lama dengan email {{ auth()->user()->email }} ikut terhubung setelah email diverifikasi.</p>
        </div>
    @else
        <x-table class="mt-6">
            <thead><tr><th>Kode</th><th>Jasa</th><th>Status</th><th>Pembayaran</th><th class="text-right">Total</th><th></th></tr></thead>
            <tbody>
                @foreach ($orders as $o)
                    <tr>
                        <td class="font-semibold">{{ $o->order_code }}<br><small class="font-normal text-muted">{{ $o->created_at->translatedFormat('j M Y') }}</small></td>
                        <td>{{ $o->service_title }}</td>
                        <td><x-badge :tone="$o->status->tone()">{{ $o->status->label() }}</x-badge></td>
                        <td><x-badge :tone="$o->payment->status->tone()">{{ $o->payment->status->label() }}</x-badge></td>
                        <td class="text-right">{{ \App\Support\Rupiah::format($o->price) }}</td>
                        <td class="text-right whitespace-nowrap">
                            <a class="font-semibold text-brand-ink" href="{{ route('orders.show', $o->order_code) }}">Lihat</a>
                            @if ($o->service && $o->service->isOrderable())<span class="text-muted"> · </span><a class="font-semibold text-brand-ink" href="{{ route('orders.create', $o->service->slug) }}">Pesan ulang</a>@endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </x-table>
        <div class="mt-4">{{ $orders->links() }}</div>
    @endif
</x-layouts.public>
