<x-layouts.staff title="Pengguna & Role">
    <h1 class="text-3xl font-extrabold tracking-tight">Pengguna &amp; Role</h1>
    <p class="mt-1 text-muted">Role provider dibuat lewat onboarding Admin, bukan lewat halaman ini. Sistem menolak menghapus satu-satunya Admin atau Superadmin aktif.</p>
    <form method="GET" action="{{ route('system.users') }}" class="glass mt-5 grid items-end gap-3 p-4 sm:grid-cols-[1.5fr_1fr_auto]">
        <label class="text-sm font-semibold">Cari nama atau email<input class="field mt-1 font-normal" name="q" value="{{ $f['q'] ?? '' }}" maxlength="100"></label>
        <label class="text-sm font-semibold">Role<select class="field mt-1 font-normal" name="role"><option value="">Semua</option>@foreach (\App\Enums\Role::cases() as $r)<option value="{{ $r->value }}" @selected(($f['role'] ?? '') === $r->value)>{{ $r->label() }}</option>@endforeach</select></label>
        <x-button type="submit">Cari</x-button>
    </form>

    <x-table class="mt-5">
        <thead><tr><th>Nama</th><th>Role</th><th>Status</th><th></th></tr></thead>
        <tbody>
            @foreach ($users as $u)
                <tr>
                    <td><b>{{ $u->name }}</b>@if ($u->is(auth()->user())) <small class="text-muted">(kamu)</small>@endif<br><small class="text-muted">{{ $u->email }}</small></td>
                    <td>
                        @if ($u->role === \App\Enums\Role::Provider || $u->is(auth()->user()))
                            <x-badge :tone="$u->role->tone()">{{ $u->role->label() }}</x-badge>
                        @else
                            <form method="POST" action="{{ route('system.users.role', $u->id) }}" class="flex gap-2">@csrf
                                <select name="role" class="field" aria-label="Role {{ $u->name }}">@foreach ($assignable as $r)<option value="{{ $r->value }}" @selected($u->role === $r)>{{ $r->label() }}</option>@endforeach</select>
                                <x-button type="submit" variant="ghost">Ubah</x-button>
                            </form>
                        @endif
                    </td>
                    <td><x-badge :tone="$u->is_active ? 'ok' : 'neutral'">{{ $u->is_active ? 'Aktif' : 'Nonaktif' }}</x-badge></td>
                    <td class="text-right">@unless ($u->is(auth()->user()))<form method="POST" action="{{ route('system.users.toggle', $u->id) }}">@csrf<x-button type="submit" variant="{{ $u->is_active ? 'danger' : 'ghost' }}">{{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</x-button></form>@endunless</td>
                </tr>
            @endforeach
        </tbody>
    </x-table>
    <div class="mt-4">{{ $users->links() }}</div>
</x-layouts.staff>
