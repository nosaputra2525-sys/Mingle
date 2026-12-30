@php($pay = $order->payment)
<x-layouts.staff :title="'Pesanan '.$order->order_code">
    <p class="text-sm"><a class="font-semibold text-brand-ink" href="{{ route('admin.orders') }}">← Semua pesanan</a></p>
    <div class="mt-2 flex flex-wrap items-start justify-between gap-3">
        <div><h1 class="text-3xl font-extrabold tracking-tight">{{ $order->order_code }}</h1><p class="text-muted">{{ $order->service_title }} · {{ $order->provider->display_name }} · {{ \App\Support\Rupiah::format($order->price) }}</p></div>
        <div class="flex gap-2"><x-badge :tone="$order->status->tone()">{{ $order->status->label() }}</x-badge><x-badge :tone="$pay->status->tone()">{{ $pay->status->label() }}</x-badge></div>
    </div>

    <div class="mt-5 grid gap-6 lg:grid-cols-[minmax(0,1fr)_340px]">
        <div class="space-y-6">
            <x-glass-card strong>
                <h2 class="text-lg font-bold">Customer dan pekerjaan</h2>
                <dl class="mt-2 grid gap-1 text-sm">
                    <div class="flex justify-between gap-3"><dt class="text-muted">Nama</dt><dd class="font-semibold">{{ $order->customer_name }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-muted">Kontak</dt><dd class="font-semibold">{{ $order->customer_contact }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-muted">Email</dt><dd class="break-all font-semibold">{{ $order->customer_email }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-muted">Deadline</dt><dd class="font-semibold">{{ $order->deadline->translatedFormat('j F Y') }}</dd></div>
                </dl>
                <p class="mt-3 whitespace-pre-line text-sm">{{ $order->job_details }}</p>
            </x-glass-card>
            <div class="panel p-5">
                <h2 class="text-lg font-bold">Riwayat</h2>
                <ol class="mt-3 divide-y divide-line">@foreach ($order->statusLogs->reverse() as $log)<li class="py-2 text-sm"><b>{{ $log->note ?? ucfirst($log->status) }}</b> <span class="text-muted">· {{ $log->actor_label }} · {{ $log->created_at->translatedFormat('j M Y, H.i') }} WIB</span></li>@endforeach</ol>
            </div>
            @foreach ($order->complaints as $c)
                <div class="panel p-5"><h2 class="text-lg font-bold">Komplain <x-badge :tone="$c->status->tone()">{{ $c->status->label() }}</x-badge></h2><p class="mt-1 text-sm">{{ $c->description }}</p>@if ($c->resolution_note)<p class="mt-2 text-sm text-muted">Penanganan: {{ $c->resolution_note }}</p>@endif</div>
            @endforeach
        </div>

        <aside class="space-y-6">
            <x-glass-card>
                <h2 class="text-lg font-bold">Pembayaran</h2>
                <dl class="mt-2 grid gap-1 text-sm">
                    <div class="flex justify-between gap-3"><dt class="text-muted">Nominal</dt><dd class="font-bold">{{ \App\Support\Rupiah::format($pay->amount) }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-muted">Metode</dt><dd>{{ $pay->method ?? '—' }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-muted">Referensi</dt><dd class="break-all">{{ $pay->reference ?? '—' }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-muted">Dicatat oleh</dt><dd>{{ $pay->recorder?->name ?? '—' }}</dd></div>
                    @if ($order->commission)
                        <div class="flex justify-between gap-3"><dt class="text-muted">Komisi {{ rtrim(rtrim(number_format($order->commission->commission_rate * 100, 2), '0'), '.') }}%</dt><dd>{{ \App\Support\Rupiah::format($order->commission->commission_amount) }} ({{ $order->commission->status }})</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-muted">Provider</dt><dd>{{ \App\Support\Rupiah::format($order->commission->provider_net_amount) }}</dd></div>
                    @endif
                </dl>
                <p class="mt-3 text-sm"><a class="font-semibold text-brand-ink" href="{{ route('admin.payments', ['status' => $pay->status === \App\Enums\PaymentStatus::Paid ? 'paid' : 'menunggu']) }}">Kelola pembayaran →</a></p>
            </x-glass-card>
            @if (! $order->status->isFinal())
                <x-glass-card strong><h2 class="text-lg font-bold">Tindakan Admin</h2><div class="mt-3"><x-reason-form :action="route('admin.orders.cancel', $order->order_code)" button="Batalkan pesanan" name="note" placeholder="Alasan pembatalan (min. 5 karakter)" /></div></x-glass-card>
            @endif
        </aside>
    </div>
</x-layouts.staff>
