<x-layouts.staff title="Komplain">
    <h1 class="text-3xl font-extrabold tracking-tight">Komplain</h1>
    <div class="mt-5 flex flex-wrap gap-2">@foreach (['open' => 'Terbuka', 'selesai' => 'Selesai'] as $k => $l)<a class="chip" href="{{ route('admin.complaints', ['status' => $k]) }}" @if ($status === $k) aria-current="true" @endif>{{ $l }}</a>@endforeach</div>

    <div class="panel mt-4 divide-y divide-line">
        @forelse ($complaints as $c)
            <div class="flex flex-wrap items-start gap-3 p-4">
                <div class="min-w-0 flex-1">
                    <p class="font-bold"><a class="text-brand-ink" href="{{ route('admin.orders.show', $c->order->order_code) }}">{{ $c->order->order_code }}</a> <x-badge :tone="$c->status->tone()">{{ $c->status->label() }}</x-badge></p>
                    <p class="text-sm text-muted">{{ $c->order->service_title }} · {{ $c->order->provider->display_name }} · {{ $c->created_at->translatedFormat('j M Y, H.i') }}</p>
                    <p class="mt-2 whitespace-pre-line text-sm">{{ $c->description }}</p>
                    @if ($c->resolution_note)<p class="mt-2 rounded-xl px-3 py-2 text-sm badge-info">{{ $c->handler?->name }}: {{ $c->resolution_note }}</p>@endif
                </div>
                @if ($c->status !== \App\Enums\ComplaintStatus::Selesai)
                    <div class="flex min-w-64 flex-col gap-2">
                        @if ($c->status === \App\Enums\ComplaintStatus::Baru)<x-reason-form :action="route('admin.complaints.handle', $c->id)" button="Mulai proses" variant="ghost" name="note" :fields="['to' => 'diproses']" placeholder="Catatan penanganan (min. 10 karakter)" />@endif
                        <x-reason-form :action="route('admin.complaints.handle', $c->id)" button="Tandai selesai" variant="primary" name="note" :fields="['to' => 'selesai']" placeholder="Hasil penyelesaian (min. 10 karakter)" />
                    </div>
                @endif
            </div>
        @empty
            <p class="p-8 text-center text-muted">Tidak ada komplain.</p>
        @endforelse
    </div>
    <div class="mt-4">{{ $complaints->links() }}</div>
</x-layouts.staff>
