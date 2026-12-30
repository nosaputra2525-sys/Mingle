<x-layouts.staff title="Pesanan">
    <h1 class="text-3xl font-extrabold tracking-tight">Monitoring Pesanan</h1>
    <form method="GET" action="{{ route('admin.orders') }}" class="glass mt-5 grid items-end gap-3 p-4 sm:grid-cols-[1.4fr_1fr_1fr_auto]">
        <label class="text-sm font-semibold">Kode pesanan<input class="field mt-1 font-normal" name="q" value="{{ $f['q'] ?? '' }}" maxlength="30" placeholder="MNG-"></label>
        <label class="text-sm font-semibold">Status<select class="field mt-1 font-normal" name="status"><option value="">Semua</option>@foreach (\App\Enums\OrderStatus::cases() as $s)<option value="{{ $s->value }}" @selected(($f['status'] ?? '') === $s->value)>{{ $s->label() }}</option>@endforeach</select></label>
        <label class="text-sm font-semibold">Pembayaran<select class="field mt-1 font-normal" name="bayar"><option value="">Semua</option>@foreach (\App\Enums\PaymentStatus::cases() as $s)<option value="{{ $s->value }}" @selected(($f['bayar'] ?? '') === $s->value)>{{ $s->label() }}</option>@endforeach</select></label>
        <x-button type="submit">Cari</x-button>
    </form>

    @if ($orders->isEmpty())
        <p class="panel mt-5 p-8 text-center text-muted">Tidak ada pesanan.</p>
    @else
        <x-table class="mt-5">
            <thead><tr><th>Kode</th><th>Jasa</th><th>Provider</th><th>Status</th><th class="text-right">Total</th></tr></thead>
            <tbody>
                @foreach ($orders as $o)
                    <tr>
                        <td><a class="font-semibold text-brand-ink" href="{{ route('admin.orders.show', $o->order_code) }}">{{ $o->order_code }}</a><br><small class="text-muted">{{ $o->created_at->translatedFormat('j M Y') }}</small></td>
                        <td>{{ $o->service_title }}<br><small class="text-muted">{{ $o->customer_name }}</small></td>
                        <td>{{ $o->provider->display_name }}</td>
                        <td><x-badge :tone="$o->status->tone()">{{ $o->status->label() }}</x-badge> <x-badge :tone="$o->payment->status->tone()">{{ $o->payment->status->label() }}</x-badge></td>
                        <td class="text-right">{{ \App\Support\Rupiah::format($o->price) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </x-table>
        <div class="mt-4">{{ $orders->links() }}</div>
    @endif
</x-layouts.staff>
