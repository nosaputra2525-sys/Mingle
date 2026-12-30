<x-layouts.staff title="Pembayaran">
    <h1 class="text-3xl font-extrabold tracking-tight">Pembayaran</h1>
    <p class="mt-1 text-muted">Cocokkan dengan mutasi rekening, lalu verifikasi. Nominal selalu dari harga pesanan; komisi 3% dihitung otomatis.</p>

    <div class="mt-5 flex flex-wrap gap-2">
        @foreach (['menunggu' => 'Menunggu verifikasi', 'pending' => 'Belum dibayar', 'paid' => 'Lunas', 'failed' => 'Gagal', 'cancelled' => 'Dibatalkan'] as $k => $l)
            <a class="chip" href="{{ route('admin.payments', ['status' => $k]) }}" @if ($status === $k) aria-current="true" @endif>{{ $l }}</a>
        @endforeach
    </div>

    <div class="panel mt-4 divide-y divide-line">
        @forelse ($payments as $p)
            @php($o = $p->order)
            <div class="flex flex-wrap items-start gap-3 p-4">
                <div class="min-w-0 flex-1">
                    <p class="font-bold"><a class="text-brand-ink" href="{{ route('admin.orders.show', $o->order_code) }}">{{ $o->order_code }}</a> <x-badge :tone="$p->status->tone()">{{ $p->status->label() }}</x-badge></p>
                    <p class="text-sm text-muted">{{ $o->service_title }} · {{ $o->provider->display_name }} · {{ $o->customer_name }}</p>
                    <p class="mt-1 text-lg font-extrabold">{{ \App\Support\Rupiah::format($p->amount) }}</p>
                    @if ($p->claimed_at)<p class="text-sm text-muted">Customer mengonfirmasi transfer {{ $p->claimed_at->translatedFormat('j M Y, H.i') }} WIB</p>@endif
                    @if ($p->status === \App\Enums\PaymentStatus::Paid)<p class="text-sm text-muted">{{ $p->method }} · {{ $p->reference ?: 'tanpa referensi' }} · dicatat {{ $p->recorder?->name }} {{ $p->paid_at?->translatedFormat('j M Y, H.i') }}</p>@endif
                    @if ($p->note)<p class="text-sm text-muted">Catatan: {{ $p->note }}</p>@endif
                </div>
                @if (in_array($p->status, [\App\Enums\PaymentStatus::Pending, \App\Enums\PaymentStatus::Failed], true) && ! $o->status->isFinal())
                    <div class="flex min-w-64 flex-col gap-2">
                        <details class="w-full">
                            <summary class="btn btn-primary inline-flex cursor-pointer list-none">Verifikasi lunas</summary>
                            <form method="POST" action="{{ route('admin.payments.verify', $o->order_code) }}" class="mt-2 grid gap-2" novalidate>
                                @csrf
                                <select name="method" class="field" aria-label="Metode">@foreach ($methods as $m)<option>{{ $m }}</option>@endforeach</select>
                                <input name="reference" class="field" maxlength="60" placeholder="Referensi / no. transaksi" aria-label="Referensi">
                                <input name="note" class="field" maxlength="255" placeholder="Catatan (opsional)" aria-label="Catatan">
                                <x-button type="submit" class="w-full">Catat lunas</x-button>
                            </form>
                        </details>
                        <x-reason-form :action="route('admin.payments.fail', $o->order_code)" button="Transfer belum ditemukan" variant="ghost" name="note" placeholder="Catatan untuk customer (min. 5 karakter)" />
                    </div>
                @endif
            </div>
        @empty
            <p class="p-8 text-center text-muted">Tidak ada pembayaran pada kategori ini.</p>
        @endforelse
    </div>
    <div class="mt-4">{{ $payments->links() }}</div>
</x-layouts.staff>
