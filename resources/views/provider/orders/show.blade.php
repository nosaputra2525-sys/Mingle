@php
    $paid = $order->payment->status === \App\Enums\PaymentStatus::Paid;
    $wa = preg_replace('/\D+/', '', $order->customer_contact);
    $wa = str_starts_with($wa, '0') ? '62'.substr($wa, 1) : $wa;
@endphp
<x-layouts.provider :title="'Pesanan '.$order->order_code">
    <p class="text-sm"><a class="font-semibold text-brand-ink" href="{{ route('provider.orders.index') }}">← Semua pesanan</a></p>
    <div class="mt-2 flex flex-wrap items-start justify-between gap-3">
        <div><h1 class="text-3xl font-extrabold tracking-tight">{{ $order->order_code }}</h1><p class="text-muted">{{ $order->service_title }} · {{ \App\Support\Rupiah::format($order->price) }}</p></div>
        <div class="flex gap-2"><x-badge :tone="$order->status->tone()">{{ $order->status->label() }}</x-badge><x-badge :tone="$order->payment->status->tone()">{{ $order->payment->status->label() }}</x-badge></div>
    </div>

    <div class="mt-5 grid gap-6 lg:grid-cols-[minmax(0,1fr)_340px]">
        <div class="space-y-6">
            <x-glass-card strong>
                <h2 class="text-lg font-bold">Detail pekerjaan</h2>
                <p class="mt-2 whitespace-pre-line">{{ $order->job_details }}</p>
                <p class="mt-3 text-sm text-muted">Deadline <b class="text-ink">{{ $order->deadline->translatedFormat('l, j F Y') }}</b></p>
            </x-glass-card>

            <div class="panel p-5">
                <h2 class="text-lg font-bold">Riwayat</h2>
                <ol class="mt-3 divide-y divide-line">
                    @foreach ($order->statusLogs->reverse() as $log)
                        <li class="py-2 text-sm"><b>{{ $log->note ?? ucfirst($log->status) }}</b> <span class="text-muted">· {{ $log->actor_label }} · {{ $log->created_at->translatedFormat('j M Y, H.i') }} WIB</span></li>
                    @endforeach
                </ol>
            </div>

            @if ($order->review)
                <div class="panel p-5"><h2 class="text-lg font-bold">Ulasan customer</h2><p class="mt-1 text-brand-ink">{{ str_repeat('★', $order->review->rating) }}</p>@if ($order->review->comment)<p class="text-sm">{{ $order->review->comment }}</p>@endif</div>
            @endif
        </div>

        <aside class="space-y-6">
            <x-glass-card>
                <h2 class="text-lg font-bold">Customer</h2>
                <dl class="mt-2 grid gap-1 text-sm">
                    <div class="flex justify-between gap-3"><dt class="text-muted">Nama</dt><dd class="font-semibold">{{ $order->customer_name }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-muted">Kontak</dt><dd class="font-semibold">{{ $order->customer_contact }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-muted">Email</dt><dd class="break-all font-semibold">{{ $order->customer_email }}</dd></div>
                </dl>
                @if (strlen($wa) >= 9)<x-button class="mt-3 w-full" variant="ghost" href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener noreferrer">Hubungi lewat WhatsApp</x-button>@endif
            </x-glass-card>

            @if (! $order->status->isFinal())
                <x-glass-card strong>
                    <h2 class="text-lg font-bold">Tindakan</h2>
                    @if ($order->status === \App\Enums\OrderStatus::Menunggu)
                        @unless ($paid)<p class="mt-2 rounded-xl px-3 py-2 text-sm badge-warn">Menunggu Admin memverifikasi pembayaran. Pesanan belum bisa diterima.</p>@endunless
                        <form method="POST" action="{{ route('provider.orders.transition', $order->order_code) }}" class="mt-3">@csrf<input type="hidden" name="to" value="diterima"><x-button type="submit" class="w-full" :disabled="! $paid">Terima pesanan</x-button></form>
                        <form method="POST" action="{{ route('provider.orders.transition', $order->order_code) }}" class="mt-4" novalidate>
                            @csrf<input type="hidden" name="to" value="ditolak">
                            <label class="block text-sm font-semibold" for="note">Alasan menolak</label>
                            <textarea id="note" name="note" class="field mt-1" maxlength="255" placeholder="Contoh: jadwal penuh pada tanggal tersebut"></textarea>
                            <x-button type="submit" variant="danger" class="mt-2 w-full">Tolak pesanan</x-button>
                        </form>
                    @elseif ($order->status === \App\Enums\OrderStatus::Diterima)
                        <form method="POST" action="{{ route('provider.orders.transition', $order->order_code) }}" class="mt-3">@csrf<input type="hidden" name="to" value="dikerjakan"><x-button type="submit" class="w-full">Mulai dikerjakan</x-button></form>
                    @elseif ($order->status === \App\Enums\OrderStatus::Dikerjakan)
                        <form method="POST" action="{{ route('provider.orders.transition', $order->order_code) }}" class="mt-3">@csrf<input type="hidden" name="to" value="selesai"><x-button type="submit" class="w-full">Tandai selesai</x-button></form>
                    @endif
                </x-glass-card>
            @endif
        </aside>
    </div>
</x-layouts.provider>
