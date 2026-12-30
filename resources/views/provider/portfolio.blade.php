<x-layouts.provider title="Portofolio">
    <h1 class="text-3xl font-extrabold tracking-tight">Portofolio</h1>
    <p class="mt-1 text-muted">Contoh hasil kerjamu, tampil di halaman jasa. Maksimal {{ $max }} item, gambar JPG/PNG/WebP sampai 2 MB.</p>

    <div class="mt-5 grid gap-6 lg:grid-cols-[minmax(0,1fr)_340px]">
        <section>
            @if ($items->isEmpty())
                <div class="panel p-10 text-center"><b class="text-lg">Belum ada item</b><p class="mt-1 text-muted">Tambahkan contoh pekerjaan agar customer lebih percaya.</p></div>
            @else
                <div class="grid gap-4 sm:grid-cols-2">
                    @foreach ($items as $item)
                        <article class="panel overflow-hidden">
                            @if ($item->media_id)
                                <img src="{{ route('media.show', $item->media_id) }}" alt="{{ $item->title }}" class="h-44 w-full object-cover" loading="lazy">
                            @else
                                <div class="cover h-44 text-5xl" data-tone="1" aria-hidden="true">{{ mb_substr($item->title, 0, 1) }}</div>
                            @endif
                            <div class="p-4">
                                <b>{{ $item->title }}</b>
                                @if ($item->caption)<p class="text-sm text-muted">{{ $item->caption }}</p>@endif
                                <div class="mt-3 flex flex-wrap gap-2">
                                    <form method="POST" action="{{ route('provider.portfolio.move', $item->id) }}">@csrf<input type="hidden" name="arah" value="up"><x-button type="submit" variant="ghost" aria-label="Geser ke depan">↑</x-button></form>
                                    <form method="POST" action="{{ route('provider.portfolio.move', $item->id) }}">@csrf<input type="hidden" name="arah" value="down"><x-button type="submit" variant="ghost" aria-label="Geser ke belakang">↓</x-button></form>
                                    <form method="POST" action="{{ route('provider.portfolio.archive', $item->id) }}">@csrf<x-button type="submit" variant="danger">Arsipkan</x-button></form>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>

        <aside>
            <form method="POST" action="{{ route('provider.portfolio.store') }}" enctype="multipart/form-data" class="glass glass-strong p-5" novalidate>
                @csrf
                <h2 class="text-lg font-bold">Tambah item</h2>
                <x-field name="title" label="Judul" class="mt-3" required />
                <x-field name="caption" label="Keterangan (opsional)" />
                <div class="mb-4">
                    <label for="service_id" class="block text-sm font-semibold">Terkait jasa (opsional)</label>
                    <select id="service_id" name="service_id" class="field mt-1"><option value="">Semua jasa</option>@foreach ($services as $s)<option value="{{ $s->id }}" @selected((int) old('service_id') === $s->id)>{{ $s->title }}</option>@endforeach</select>
                    @error('service_id')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div class="mb-4">
                    <label for="image" class="block text-sm font-semibold">Gambar</label>
                    <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" class="field mt-1 h-auto py-2" required @error('image') aria-invalid="true" @enderror>
                    @error('image')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <x-button type="submit" class="w-full">Unggah</x-button>
            </form>
        </aside>
    </div>
</x-layouts.provider>
