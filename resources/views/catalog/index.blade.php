<x-layouts.public title="Katalog Jasa">
    <h1 class="text-3xl font-extrabold tracking-tight">Katalog Jasa</h1>
    <p class="mt-1 text-muted">{{ $services->total() }} layanan tersedia</p>

    <form method="GET" action="{{ route('catalog') }}" class="glass mt-5 grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-[2fr_1.3fr_1fr_1fr_1fr_auto] lg:items-end">
        <label class="block text-sm font-semibold">Cari
            <input class="field mt-1 font-normal" type="search" name="q" value="{{ $f['q'] ?? '' }}" maxlength="100" placeholder="Contoh: desain poster">
        </label>
        <label class="block text-sm font-semibold">Kategori
            <select class="field mt-1 font-normal" name="kategori">
                <option value="">Semua</option>
                @foreach ($categories as $c)<option value="{{ $c->slug }}" @selected(($f['kategori'] ?? '') === $c->slug)>{{ $c->name }}</option>@endforeach
            </select>
        </label>
        <label class="block text-sm font-semibold">Harga
            <select class="field mt-1 font-normal" name="harga">
                <option value="">Semua</option>
                <option value="murah" @selected(($f['harga'] ?? '') === 'murah')>Di bawah Rp50.000</option>
                <option value="sedang" @selected(($f['harga'] ?? '') === 'sedang')>Rp50.000 – Rp200.000</option>
                <option value="mahal" @selected(($f['harga'] ?? '') === 'mahal')>Di atas Rp200.000</option>
            </select>
        </label>
        <label class="block text-sm font-semibold">Rating
            <select class="field mt-1 font-normal" name="rating">
                <option value="">Semua</option>
                <option value="4.5" @selected(($f['rating'] ?? '') === '4.5')>4,5 ke atas</option>
                <option value="4.8" @selected(($f['rating'] ?? '') === '4.8')>4,8 ke atas</option>
            </select>
        </label>
        <label class="block text-sm font-semibold">Urutkan
            <select class="field mt-1 font-normal" name="urut">
                @foreach (['terbaru' => 'Terbaru', 'rating' => 'Rating tertinggi', 'termurah' => 'Termurah', 'termahal' => 'Termahal'] as $k => $l)
                    <option value="{{ $k }}" @selected(($f['urut'] ?? 'terbaru') === $k)>{{ $l }}</option>
                @endforeach
            </select>
        </label>
        <x-button type="submit">Terapkan</x-button>
    </form>

    @if ($services->isEmpty())
        <div class="panel mt-6 p-10 text-center">
            <b class="text-lg">Tidak ada jasa yang cocok</b>
            <p class="mt-1 text-muted">Coba kata kunci lain atau hapus beberapa filter.</p>
            <x-button class="mt-4" :href="route('catalog')" variant="ghost">Reset filter</x-button>
        </div>
    @else
        <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($services as $service)<x-service-card :service="$service" />@endforeach
        </div>
        <div class="mt-6">{{ $services->links() }}</div>
    @endif
</x-layouts.public>
