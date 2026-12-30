<x-layouts.staff title="Audit Log">
<p class="mb-4 max-w-3xl text-sm text-muted">Catatan aktivitas pengelolaan website. Hanya Super Admin yang dapat melihatnya, dan catatan tidak dapat diubah atau dihapus dari antarmuka. Kata sandi dan token tidak pernah dicatat.</p>

@if ($errors->any())
    <div role="alert" class="mb-4 rounded-xl border border-danger/40 bg-danger/10 px-4 py-3 text-sm text-danger">
        @foreach ($errors->all() as $message)<p>{{ $message }}</p>@endforeach
    </div>
@endif

<form method="GET" class="card mb-5 grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-6 lg:items-end">
    <div class="lg:col-span-2">
        <label for="q" class="label">Cari keterangan</label>
        <input id="q" name="q" value="{{ $filters['q'] }}" maxlength="100" placeholder="mis. berita, stok, kabinet" class="input">
    </div>
    <div>
        <label for="aksi" class="label">Aksi</label>
        <select id="aksi" name="aksi" class="input">
            <option value="">Semua aksi</option>
            @foreach ($actions as $action)
                <option value="{{ $action }}" @selected($filters['aksi'] === $action)>{{ $action }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="pengguna" class="label">Pengguna</label>
        <select id="pengguna" name="pengguna" class="input">
            <option value="">Semua pengguna</option>
            @foreach ($users as $user)
                <option value="{{ $user->id }}" @selected((string) $filters['pengguna'] === (string) $user->id)>{{ $user->name }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="dari" class="label">Dari</label>
        <input id="dari" name="dari" type="date" value="{{ $filters['dari'] }}" class="input">
    </div>
    <div>
        <label for="sampai" class="label">Sampai</label>
        <input id="sampai" name="sampai" type="date" value="{{ $filters['sampai'] }}" class="input">
    </div>
    <div class="flex gap-2 sm:col-span-2 lg:col-span-6">
        <button type="submit" class="btn-primary">Terapkan</button>
        <a href="{{ route('admin.audit.index') }}" class="btn-ghost">Atur ulang</a>
    </div>
</form>

@if ($logs->isEmpty())
    <div class="empty-state" data-ui-state="empty">Tidak ada catatan yang cocok.</div>
@else
    <div class="card overflow-x-auto">
        <table class="table-base">
            <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Keterangan</th><th>Objek</th></tr></thead>
            <tbody>
                @foreach ($logs as $log)
                    <tr>
                        <td class="whitespace-nowrap text-muted">{{ $log->created_at?->translatedFormat('d M Y, H:i:s') }}</td>
                        <td class="whitespace-nowrap">{{ $log->user?->name ?? 'Sistem / tamu' }}</td>
                        <td><span class="badge bg-neon/15 font-mono text-accent">{{ $log->action }}</span></td>
                        <td class="max-w-md">{{ $log->description }}</td>
                        <td class="whitespace-nowrap font-mono text-xs text-muted">{{ $log->entity_type ? class_basename($log->entity_type).' #'.$log->entity_id : '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $logs->links() }}</div>
@endif
</x-layouts.staff>
