@php($editing = $service->exists)
<x-layouts.provider :title="$editing ? 'Ubah Jasa' : 'Jasa Baru'">
    <p class="text-sm"><a class="font-semibold text-brand-ink" href="{{ route('provider.services.index') }}">← Kembali ke Jasa Saya</a></p>
    <h1 class="mt-2 text-3xl font-extrabold tracking-tight">{{ $editing ? 'Ubah Jasa' : 'Ajukan Jasa Baru' }}</h1>

    <div class="mt-5 grid gap-6 lg:grid-cols-[minmax(0,1fr)_320px]">
        <form method="POST" action="{{ $editing ? route('provider.services.update', $service->id) : route('provider.services.store') }}" class="panel p-5" novalidate>
            @csrf
            @if ($editing) @method('PUT') @endif

            <div class="mb-4">
                <label for="category_id" class="block text-sm font-semibold">Kategori</label>
                <select id="category_id" name="category_id" class="field mt-1" @error('category_id') aria-invalid="true" @enderror>
                    @foreach ($categories as $c)<option value="{{ $c->id }}" @selected((int) old('category_id', $service->category_id) === $c->id)>{{ $c->name }}</option>@endforeach
                </select>
                @error('category_id')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <x-field name="title" label="Judul jasa" :value="$service->title" required />
            <div class="grid gap-x-4 sm:grid-cols-3">
                <x-field name="price" label="Harga (Rp)" type="number" :value="$service->price" min="1000" step="1000" required />
                <x-field name="unit" label="Satuan" :value="$service->unit" hint="Contoh: paket, sesi, desain" />
                <x-field name="estimated_days" label="Estimasi (hari)" type="number" :value="$service->estimated_days" min="1" max="90" required />
            </div>
            <div class="mb-4">
                <label for="description" class="block text-sm font-semibold">Deskripsi</label>
                <textarea id="description" name="description" class="field mt-1 min-h-40" maxlength="3000" required @error('description') aria-invalid="true" @enderror>{{ old('description', $service->description) }}</textarea>
                <p class="mt-1 text-xs text-muted">Jelaskan apa yang kamu kerjakan, hasil akhir, jumlah revisi, dan batasannya.</p>
                @error('description')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <x-button type="submit">{{ $editing ? 'Simpan perubahan' : 'Ajukan jasa' }}</x-button>
        </form>

        <aside>
            <x-glass-card strong>
                <h2 class="text-lg font-bold">Sebelum mengajukan</h2>
                <ul class="mt-2 list-disc space-y-1 pl-5 text-sm text-muted">
                    <li>Jasa baru diperiksa Admin dulu, baru tampil di katalog.</li>
                    <li>Mengubah judul, deskripsi, atau kategori jasa yang sudah terbit mengembalikannya ke moderasi. Mengubah harga tidak.</li>
                    <li>Dilarang: joki tugas, skripsi, ujian, atau absensi; penipuan; peretasan; barang atau jasa terlarang.</li>
                    <li>Bimbingan skripsi boleh sebatas konsultasi dan pendampingan.</li>
                </ul>
            </x-glass-card>
        </aside>
    </div>
</x-layouts.provider>
