<x-layouts.provider title="Jasa Saya">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div><h1 class="text-3xl font-extrabold tracking-tight">Jasa Saya</h1><p class="mt-1 text-muted">Jasa baru ditinjau Admin sebelum tampil di katalog.</p></div>
        <x-button :href="route('provider.services.create')">+ Tambah jasa</x-button>
    </div>

    @if ($services->isEmpty())
        <div class="panel mt-6 p-10 text-center"><b class="text-lg">Belum ada jasa</b><p class="mt-1 text-muted">Ajukan jasa pertamamu untuk mulai menerima pesanan.</p></div>
    @else
        <div class="panel mt-6 divide-y divide-line">
            @foreach ($services as $s)
                <div class="flex flex-wrap items-center gap-3 p-4">
                    <div class="min-w-0 flex-1">
                        <p class="font-bold">{{ $s->title }}</p>
                        <p class="text-sm text-muted">{{ $s->category->name }} · {{ \App\Support\Rupiah::format($s->price) }} / {{ $s->unit }} · {{ $s->estimated_days }} hari @if ($s->open_orders_count) · {{ $s->open_orders_count }} pesanan berjalan @endif</p>
                        @if ($s->rejection_reason)
                            <p class="mt-2 rounded-xl px-3 py-2 text-sm {{ $s->status === \App\Enums\ServiceStatus::Revision ? 'badge-info' : 'badge-bad' }}">Catatan Admin: {{ $s->rejection_reason }}</p>
                        @endif
                    </div>
                    <x-badge :tone="$s->status->tone()">{{ $s->status->label() }}</x-badge>
                    <div class="flex flex-wrap gap-2">
                        @if (in_array($s->status, [\App\Enums\ServiceStatus::Pending, \App\Enums\ServiceStatus::Revision, \App\Enums\ServiceStatus::Published, \App\Enums\ServiceStatus::Inactive], true))
                            <x-button :href="route('provider.services.edit', $s->id)" variant="ghost">Edit</x-button>
                        @endif
                        @if ($s->status === \App\Enums\ServiceStatus::Revision)
                            <form method="POST" action="{{ route('provider.services.resubmit', $s->id) }}">@csrf<x-button type="submit">Ajukan ulang</x-button></form>
                        @endif
                        @if (! $s->deactivated_by_admin && in_array($s->status, [\App\Enums\ServiceStatus::Published, \App\Enums\ServiceStatus::Inactive], true))
                            <form method="POST" action="{{ route('provider.services.toggle', $s->id) }}">@csrf<x-button type="submit" variant="ghost">{{ $s->status === \App\Enums\ServiceStatus::Published ? 'Nonaktifkan' : 'Aktifkan' }}</x-button></form>
                        @endif
                        @if ($s->status !== \App\Enums\ServiceStatus::Archived)
                            <form method="POST" action="{{ route('provider.services.archive', $s->id) }}">@csrf<x-button type="submit" variant="danger">Arsipkan</x-button></form>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</x-layouts.provider>
