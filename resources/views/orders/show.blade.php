@php
    $payment = $order->payment;
    $final = $order->status->isFinal();
    $steps = ['Pesanan dibuat', 'Pembayaran lunas', 'Dikerjakan', 'Selesai'];
@endphp
<x-layouts.public :title="'Pesanan '.$view['code']">
    @if (session('created'))
        <x-glass-card strong class="mb-6">
            <h1 class="text-2xl font-extrabold tracking-tight">Pesanan berhasil dibuat</h1>
            <p class="text-muted">Simpan kode ini. Dengan kode inilah kamu melacak pesanan, tanpa perlu akun.</p>
            <div class="mt-3 flex flex-wrap items-center gap-3 rounded-xl border-2 border-dashed border-brand-ink bg-brand-soft p-4">
                <b class="text-3xl font-extrabold tracking-widest">{{ $view['code'] }}</b>
                <button type="button" class="btn btn-ghost" data-copy="{{ $view['code'] }}">Salin</button>
            </div>
        </x-glass-card>
    @endif

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_340px]">
        <div class="space-y-6">
            <x-glass-card strong>
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-sm text-muted">Kode pesanan</p>
                        <p class="text-2xl font-extrabold tracking-wider">{{ $view['code'] }}</p>
                        <p class="mt-1 font-semibold">{{ $view['service'] }}</p>
                        <p class="text-sm text-muted">oleh {{ $view['provider'] }} · dipesan {{ $view['ordered_at']->translatedFormat('j M Y, H.i') }} WIB</p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <x-badge :tone="$order->status->tone()">{{ $view['status_label'] }}</x-badge>
                        <x-badge :tone="$payment->status->tone()">{{ $view['payment_label'] }}</x-badge>
                    </div>
                </div>

                @if ($stage < 0)
                    <p class="mt-4 rounded-xl px-4 py-3 text-sm font-semibold badge-bad">Pesanan ini {{ strtolower($view['status_label']) }}.</p>
                @else
                    <div class="stepper mt-5" role="list">
                        @foreach ($steps as $i => $label)<div role="listitem" @if ($i <= $stage) data-done @endif>{{ $label }}</div>@endforeach
                    </div>
                @endif
            </x-glass-card>

            <div class="panel p-5">
                <h2 class="text-lg font-bold">Riwayat</h2>
                <ol class="mt-3 divide-y divide-line">
                    @foreach (array_reverse($view['timeline']) as $log)
                        <li class="py-2 text-sm"><b>{{ $log['note'] ?? ucfirst($log['status']) }}</b> <span class="text-muted">· {{ $log['at']->translatedFormat('j M Y, H.i') }} WIB</span></li>
                    @endforeach
                </ol>
            </div>

            @if ($order->status === \App\Enums\OrderStatus::Selesai)
                <div class="panel p-5">
                    @if ($order->review)
                        <p class="font-semibold">Ulasanmu: <span class="text-brand-ink">{{ str_repeat('★', $order->review->rating) }}</span></p>
                        @if ($order->review->comment)<p class="text-sm">{{ $order->review->comment }}</p>@endif
                    @else
                        <h2 class="text-lg font-bold">Beri ulasan</h2>
                        <form method="POST" action="{{ route('orders.review', $view['code']) }}" class="mt-3" novalidate>
                            @csrf
                            <label class="block text-sm font-semibold" for="rating">Rating</label>
                            <select id="rating" name="rating" class="field mt-1">
                                @foreach ([5, 4, 3, 2, 1] as $n)<option value="{{ $n }}" @selected((int) old('rating', 5) === $n)>{{ $n }} dari 5</option>@endforeach
                            </select>
                            @error('rating')<p class="field-error">{{ $message }}</p>@enderror
                            <label class="mt-3 block text-sm font-semibold" for="comment">Ulasan (opsional)</label>
                            <textarea id="comment" name="comment" class="field mt-1" maxlength="1000">{{ old('comment') }}</textarea>
                            @error('comment')<p class="field-error">{{ $message }}</p>@enderror
                            <x-button type="submit" class="mt-3">Kirim ulasan</x-button>
                        </form>
                    @endif
                </div>
            @endif
        </div>

        <aside class="space-y-6">
            @if (! $final && $payment->status !== \App\Enums\PaymentStatus::Paid)
                <x-glass-card strong>
                    <h2 class="text-lg font-bold">Instruksi pembayaran</h2>
                    <p class="mt-1 text-sm text-muted">Transfer tepat sesuai nominal, lalu cantumkan kode pesanan pada berita transfer.</p>
                    <dl class="mt-3 grid gap-1 text-sm">
                        <div class="flex justify-between gap-3"><dt class="text-muted">Nominal</dt><dd class="font-bold">{{ \App\Support\Rupiah::format($view['price']) }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-muted">Bank</dt><dd class="font-semibold">{{ $bank['name'] }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-muted">No. rekening</dt><dd class="font-semibold">{{ $bank['number'] }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-muted">Atas nama</dt><dd class="font-semibold">{{ $bank['holder'] }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-muted">Berita</dt><dd class="font-semibold">{{ $view['code'] }}</dd></div>
                    </dl>
                    @if ($payment->claimed_at && $payment->status === \App\Enums\PaymentStatus::Pending)
                        <p class="mt-4 rounded-xl px-4 py-3 text-sm font-semibold badge-info">Menunggu verifikasi Admin. Konfirmasimu tercatat {{ $payment->claimed_at->translatedFormat('j M, H.i') }} WIB.</p>
                    @else
                        @if ($payment->status === \App\Enums\PaymentStatus::Failed)
                            <p class="mt-4 rounded-xl px-4 py-3 text-sm font-semibold badge-warn">Transfer belum ditemukan Admin{{ $payment->note ? ': '.$payment->note : '' }}. Setelah transfer, konfirmasi lagi.</p>
                        @endif
                        <form method="POST" action="{{ route('orders.claim', $view['code']) }}" class="mt-4">
                            @csrf
                            <x-button type="submit" class="w-full">Saya sudah transfer</x-button>
                        </form>
                    @endif
                    <p class="mt-3 text-xs text-muted">Penyedia baru mulai mengerjakan setelah Admin memverifikasi pembayaranmu.</p>
                </x-glass-card>
            @endif

            <details class="panel p-5 text-sm" @if ($errors->has('description')) open @endif>
                <summary class="cursor-pointer font-bold">Ada masalah? Ajukan komplain</summary>
                <form method="POST" action="{{ route('orders.complain', $view['code']) }}" class="mt-3" novalidate>
                    @csrf
                    <label class="block text-sm font-semibold" for="description">Ceritakan masalahnya</label>
                    <textarea id="description" name="description" class="field mt-1" maxlength="1000">{{ old('description') }}</textarea>
                    @error('description')<p class="field-error">{{ $message }}</p>@enderror
                    <x-button type="submit" variant="ghost" class="mt-2 w-full">Kirim komplain</x-button>
                </form>
            </details>
            <div class="panel p-5 text-sm">
                <b>Butuh bantuan?</b>
                <p class="mt-1 text-muted">Ada masalah dengan pesanan ini? Hubungi Admin lewat kontak di bagian bawah halaman dan sebutkan kode {{ $view['code'] }}.</p>
            </div>
        </aside>
    </div>
</x-layouts.public>
