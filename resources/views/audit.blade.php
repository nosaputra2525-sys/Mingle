<x-layouts.staff title="Audit Log">
    <h1 class="text-3xl font-extrabold tracking-tight">Audit Log</h1>
    <p class="mt-1 text-muted">Catatan aktivitas penting. Hanya-baca: tidak ada yang bisa mengubah atau menghapusnya. Password dan token tidak pernah dicatat.</p>

    <form method="GET" action="{{ route('audit') }}" class="glass mt-5 grid items-end gap-3 p-4 sm:grid-cols-[1.4fr_1fr_1fr_auto]">
        <label class="text-sm font-semibold">Cari aktor atau keterangan<input class="field mt-1 font-normal" name="q" value="{{ $f['q'] ?? '' }}" maxlength="100"></label>
        <label class="text-sm font-semibold">Aksi<select class="field mt-1 font-normal" name="aksi"><option value="">Semua</option>@foreach ($actions as $a)<option @selected(($f['aksi'] ?? '') === $a)>{{ $a }}</option>@endforeach</select></label>
        <label class="text-sm font-semibold">Entitas<select class="field mt-1 font-normal" name="entitas"><option value="">Semua</option>@foreach ($entities as $e)<option @selected(($f['entitas'] ?? '') === $e)>{{ $e }}</option>@endforeach</select></label>
        <x-button type="submit">Filter</x-button>
    </form>

    <x-table class="mt-5">
        <thead><tr><th>Waktu</th><th>Aktor</th><th>Aksi</th><th>Entitas</th><th>Keterangan</th></tr></thead>
        <tbody>
            @forelse ($logs as $l)
                <tr>
                    <td class="whitespace-nowrap text-muted">{{ $l->created_at->translatedFormat('j M Y, H.i') }}</td>
                    <td>{{ $l->actor_label }}</td>
                    <td class="font-semibold">{{ $l->action }}</td>
                    <td><small class="text-muted">{{ $l->entity_type }}@if ($l->entity_id) #{{ $l->entity_id }}@endif</small></td>
                    <td>{{ $l->description }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-muted">Tidak ada catatan.</td></tr>
            @endforelse
        </tbody>
    </x-table>
    <div class="mt-4">{{ $logs->links() }}</div>
</x-layouts.staff>
