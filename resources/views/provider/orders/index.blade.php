<x-layouts.provider title="Pesanan">
    <h1 class="text-3xl font-extrabold tracking-tight">Pesanan Masuk</h1>
    <p class="mt-1 text-muted">Pesanan baru bisa diterima setelah Admin memverifikasi pembayaran.</p>

    <form method="GET" class="mt-4 flex flex-wrap items-center gap-2" aria-label="Filter status">
        <a class="chip" href="{{ route('provider.orders.index') }}" @if (! $status) aria-current="true" @endif>Semua</a>
        @foreach (\App\Enums\OrderStatus::cases() as $s)
            <a class="chip" href="{{ route('provider.orders.index', ['status' => $s->value]) }}" @if ($status === $s->value) aria-current="true" @endif>{{ $s->label() }}</a>
        @endforeach
    </form>

    @if ($orders->isEmpty())
        <div class="panel mt-6 p-10 text-center"><b class="text-lg">Tidak ada pesanan</b><p class="mt-1 text-muted">Pesanan yang masuk akan tampil di sini.</p></div>
    @else
        <x-table class="mt-5">
            <thead><tr><th>Pesanan</th><th>Customer</th><th>Status</th><th class="text-right">Total</th><th></th></tr></thead>
            <tbody>
                @foreach ($orders as $o)
                    <tr>
                        <td><b>{{ $o->service_title }}</b><br><small class="text-muted">{{ $o->order_code }} · {{ $o->created_at->translatedFormat('j M Y') }}</small></td>
                        <td>{{ $o->customer_name }}<br><small class="text-muted">Deadline {{ $o->deadline->translatedFormat('j M Y') }}</small></td>
                        <td><x-badge :tone="$o->status->tone()">{{ $o->status->label() }}</x-badge> <x-badge :tone="$o->payment->status->tone()">{{ $o->payment->status->label() }}</x-badge></td>
                        <td class="text-right">{{ \App\Support\Rupiah::format($o->price) }}</td>
                        <td class="text-right"><a class="font-semibold text-brand-ink" href="{{ route('provider.orders.show', $o->order_code) }}">Detail</a></td>
                    </tr>
                @endforeach
            </tbody>
        </x-table>
        <div class="mt-4">{{ $orders->links() }}</div>
    @endif
</x-layouts.provider>
