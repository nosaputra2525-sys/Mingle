<x-layouts.staff title="Akun">
    <h1 class="text-3xl font-extrabold tracking-tight">Akun Pengguna</h1>
    <p class="mt-1 text-muted">Customer dan provider. Akun Admin dan Superadmin dikelola Superadmin.</p>
    <form method="GET" action="{{ route('admin.users') }}" class="glass mt-5 grid items-end gap-3 p-4 sm:grid-cols-[1.5fr_1fr_auto]">
        <label class="text-sm font-semibold">Cari nama atau email<input class="field mt-1 font-normal" name="q" value="{{ $f['q'] ?? '' }}" maxlength="100"></label>
        <label class="text-sm font-semibold">Role<select class="field mt-1 font-normal" name="role"><option value="">Semua</option><option value="customer" @selected(($f['role'] ?? '') === 'customer')>Customer</option><option value="provider" @selected(($f['role'] ?? '') === 'provider')>Provider</option></select></label>
        <x-button type="submit">Cari</x-button>
    </form>
    <x-table class="mt-5">
        <thead><tr><th>Nama</th><th>Role</th><th>Status</th><th>Login terakhir</th><th></th></tr></thead>
        <tbody>
            @forelse ($users as $u)
                <tr>
                    <td><b>{{ $u->name }}</b><br><small class="text-muted">{{ $u->email }}</small></td>
                    <td><x-badge :tone="$u->role->tone()">{{ $u->role->label() }}</x-badge></td>
                    <td><x-badge :tone="$u->is_active ? 'ok' : 'neutral'">{{ $u->is_active ? 'Aktif' : 'Nonaktif' }}</x-badge></td>
                    <td class="text-muted">{{ $u->last_login_at?->translatedFormat('j M Y, H.i') ?? '—' }}</td>
                    <td class="text-right"><form method="POST" action="{{ route('admin.users.toggle', $u->id) }}">@csrf<x-button type="submit" variant="{{ $u->is_active ? 'danger' : 'ghost' }}">{{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</x-button></form></td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-muted">Tidak ada akun.</td></tr>
            @endforelse
        </tbody>
    </x-table>
    <div class="mt-4">{{ $users->links() }}</div>
</x-layouts.staff>
