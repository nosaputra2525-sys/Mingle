<x-layouts.staff title="Moderasi Jasa">
    <h1 class="text-3xl font-extrabold tracking-tight">Moderasi Jasa</h1>
    <p class="mt-1 text-muted">Jasa hanya tampil di katalog setelah disetujui. Kata kunci kebijakan hanya peringatan; keputusan ada pada Admin.</p>

    <div class="mt-5 flex flex-wrap gap-2">
        @foreach (\App\Enums\ServiceStatus::cases() as $s)
            <a class="chip" href="{{ route('admin.services', ['status' => $s->value]) }}" @if ($status === $s->value) aria-current="true" @endif>{{ $s->label() }} ({{ $counts[$s->value] ?? 0 }})</a>
        @endforeach
    </div>

    <div class="panel mt-4 divide-y divide-line">
        @forelse ($services as $s)
            <div class="flex flex-wrap items-start gap-3 p-4">
                <div class="min-w-0 flex-1">
                    <p class="font-bold">{{ $s->title }} <x-badge :tone="$s->status->tone()">{{ $s->status->label() }}</x-badge></p>
                    <p class="text-sm text-muted">{{ $s->provider->display_name }} · {{ $s->category->name }} · {{ \App\Support\Rupiah::format($s->price) }} / {{ $s->unit }} · {{ $s->estimated_days }} hari</p>
                    <p class="mt-2 whitespace-pre-line text-sm">{{ $s->description }}</p>
                    @if (! empty($flags[$s->id]))<p class="mt-2 rounded-xl px-3 py-2 text-sm badge-bad">Indikasi pelanggaran kebijakan: {{ implode(', ', $flags[$s->id]) }}.</p>@endif
                    @if ($s->rejection_reason)<p class="mt-2 rounded-xl px-3 py-2 text-sm badge-info">Alasan: {{ $s->rejection_reason }}@if ($s->moderator) ({{ $s->moderator->name }}, {{ $s->moderated_at?->translatedFormat('j M Y') }})@endif</p>@endif
                </div>
                <div class="flex min-w-60 flex-col gap-2">
                    @if ($s->status === \App\Enums\ServiceStatus::Pending)
                        <form method="POST" action="{{ route('admin.services.approve', $s->id) }}" class="grid gap-2">
                            @csrf
                            @if (! empty($flags[$s->id]))<label class="flex items-start gap-2 text-xs"><input type="checkbox" name="ack" value="1" class="mt-0.5"> Saya sudah meninjau indikasi di atas dan tetap menyetujui</label>@endif
                            <x-button type="submit">Setujui</x-button>
                        </form>
                        <x-reason-form :action="route('admin.services.revision', $s->id)" button="Minta perbaikan" variant="ghost" placeholder="Apa yang harus diperbaiki? (min. 10 karakter)" />
                    @endif
                    @if (in_array($s->status, [\App\Enums\ServiceStatus::Pending, \App\Enums\ServiceStatus::Revision], true))
                        <x-reason-form :action="route('admin.services.reject', $s->id)" button="Tolak" placeholder="Alasan penolakan (min. 10 karakter)" />
                    @endif
                    @if ($s->status === \App\Enums\ServiceStatus::Published)
                        <x-reason-form :action="route('admin.services.deactivate', $s->id)" button="Nonaktifkan" placeholder="Alasan penonaktifan (min. 10 karakter)" />
                    @endif
                    @if ($s->status === \App\Enums\ServiceStatus::Inactive)
                        <form method="POST" action="{{ route('admin.services.reactivate', $s->id) }}">@csrf<x-button type="submit" variant="ghost">Aktifkan kembali</x-button></form>
                    @endif
                </div>
            </div>
        @empty
            <p class="p-8 text-center text-muted">Tidak ada jasa dengan status ini.</p>
        @endforelse
    </div>
    <div class="mt-4">{{ $services->links() }}</div>
</x-layouts.staff>
