<x-layouts.staff title="Kategori">
    <h1 class="text-3xl font-extrabold tracking-tight">Kategori Jasa</h1>
    <p class="mt-1 text-muted">Kategori nonaktif menyembunyikan semua jasanya dari katalog. Alamat (slug) tidak berubah saat nama diganti.</p>

    <form method="POST" action="{{ route('admin.categories.store') }}" class="glass mt-5 grid items-end gap-x-3 p-4 sm:grid-cols-[1.2fr_1.5fr_90px_auto]" novalidate>
        @csrf
        <x-field name="name" label="Nama kategori baru" required />
        <x-field name="description" label="Deskripsi" />
        <x-field name="sort_order" label="Urutan" type="number" value="0" min="0" max="999" />
        <div class="mb-4"><x-button type="submit">Tambah</x-button></div>
    </form>

    <div class="panel mt-5 divide-y divide-line">
        @foreach ($categories as $c)
            <div class="p-4">
                <form method="POST" action="{{ route('admin.categories.update', $c->id) }}" class="grid items-end gap-3 sm:grid-cols-[1.2fr_1.5fr_90px_auto]" novalidate>
                    @csrf @method('PUT')
                    <label class="text-sm font-semibold">Nama<input name="name" class="field mt-1 font-normal" value="{{ $c->name }}" maxlength="80"></label>
                    <label class="text-sm font-semibold">Deskripsi<input name="description" class="field mt-1 font-normal" value="{{ $c->description }}" maxlength="255"></label>
                    <label class="text-sm font-semibold">Urutan<input name="sort_order" type="number" class="field mt-1 font-normal" value="{{ $c->sort_order }}" min="0" max="999"></label>
                    <x-button type="submit" variant="ghost">Simpan</x-button>
                </form>
                <form method="POST" action="{{ route('admin.categories.toggle', $c->id) }}" class="mt-2 flex flex-wrap items-center gap-3 text-sm">
                    @csrf
                    <x-badge :tone="$c->is_active ? 'ok' : 'neutral'">{{ $c->is_active ? 'Aktif' : 'Nonaktif' }}</x-badge>
                    <span class="text-muted">{{ $c->services_count }} jasa · /katalog?kategori={{ $c->slug }}</span>
                    <x-button type="submit" variant="{{ $c->is_active ? 'danger' : 'ghost' }}">{{ $c->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</x-button>
                </form>
            </div>
        @endforeach
    </div>
</x-layouts.staff>
