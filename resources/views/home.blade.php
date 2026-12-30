@php($s = \App\Models\SiteSetting::cached())
<x-layouts.public description="Temukan jasa desain, les privat, dokumentasi, dan lainnya dari penyedia terverifikasi di Bandung.">
    <section class="grid items-center gap-8 py-6 lg:grid-cols-[1.1fr_0.9fr]">
        <div class="opening-item">
            <x-badge tone="brand">{{ $s['landing.badge'] ?? 'Dikerjakan penyedia terverifikasi di Bandung' }}</x-badge>
            <h1 class="hero-title mt-4 text-4xl font-extrabold leading-[1.05] tracking-tight sm:text-6xl">
                {{ $s['landing.title'] ?? 'Temukan jasa yang kamu butuhkan!' }}
                @if (! empty($s['landing.title_accent']))<span class="block text-brand-ink">{{ $s['landing.title_accent'] }}</span>@endif
            </h1>
            <p class="mt-4 max-w-xl text-lg text-muted">{{ $s['landing.description'] ?? 'Pesan tanpa akun, lacak dengan satu kode pesanan.' }}</p>
            <form method="GET" action="{{ route('catalog') }}" class="mt-6 flex max-w-xl gap-2" role="search">
                <label class="sr-only" for="q">Cari jasa</label>
                <input id="q" name="q" type="search" maxlength="100" class="field" placeholder="Cari layanan, contoh: desain poster">
                <x-button type="submit">Cari</x-button>
            </form>
            <div class="mt-4 flex flex-wrap gap-2">
                <x-button :href="route('catalog')">Jelajahi Katalog</x-button>
                <x-button :href="route('providers.join')" variant="ghost">Jadi Penyedia Jasa</x-button>
            </div>
        </div>
        <x-glass-card strong class="opening-item">
            <h2 class="text-lg font-bold">Cara pesan di MINGLE</h2>
            <ol class="mt-4 grid gap-4">
                @foreach ([['Pilih jasa', 'Bandingkan harga, rating, dan portofolio penyedia.'], ['Isi form pesanan', 'Tanpa akun. Cukup nama, kontak, dan detail pekerjaan.'], ['Transfer dan dapat kode', 'Kode pesanan seperti MNG-7K2P9X muncul setelah pesanan dibuat.'], ['Lacak sampai selesai', 'Pantau status kapan saja lewat kode, lalu beri ulasan.']] as $i => [$t, $d])
                    <li class="flex gap-3">
                        <span class="badge badge-brand h-7 w-7 shrink-0 justify-center">{{ $i + 1 }}</span>
                        <span><b class="block">{{ $t }}</b><span class="text-sm text-muted">{{ $d }}</span></span>
                    </li>
                @endforeach
            </ol>
        </x-glass-card>
    </section>

    <section class="mt-10">
        <h2 class="text-2xl font-bold tracking-tight">Kategori layanan</h2>
        <div class="mt-4 grid grid-cols-2 gap-3 md:grid-cols-4">
            @foreach ($categories as $c)
                <a href="{{ route('catalog', ['kategori' => $c->slug]) }}" class="panel card-link flex flex-col gap-2 p-4">
                    <span class="cover h-10 w-10 rounded-xl text-lg" data-tone="{{ $c->tone() }}" aria-hidden="true">{{ mb_substr($c->name, 0, 1) }}</span>
                    <b class="text-sm leading-snug">{{ $c->name }}</b>
                    <span class="text-xs text-muted">{{ $c->published_count }} layanan</span>
                </a>
            @endforeach
        </div>
    </section>

    <section class="mt-10">
        <div class="flex items-end justify-between gap-3">
            <h2 class="text-2xl font-bold tracking-tight">Jasa pilihan</h2>
            <a class="text-sm font-semibold text-brand-ink" href="{{ route('catalog') }}">Lihat semua</a>
        </div>
        @if ($featured->isEmpty())
            <p class="panel mt-4 p-6 text-center text-muted">Belum ada jasa yang terbit.</p>
        @else
            <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($featured as $service)<x-service-card :service="$service" />@endforeach
            </div>
        @endif
    </section>

    <section class="mt-10 grid gap-4 md:grid-cols-3">
        @foreach ([['Penyedia terverifikasi', 'Setiap penyedia divalidasi Admin sebelum bisa menawarkan jasa.'], ['Jasa dimoderasi', 'Jasa baru diperiksa Admin dan baru tampil setelah disetujui.'], ['Bisa dilaporkan', 'Menemukan jasa mencurigakan? Laporkan dari halaman detail jasa.']] as [$t, $d])
            <x-glass-card><b>{{ $t }}</b><p class="mt-1 text-sm text-muted">{{ $d }}</p></x-glass-card>
        @endforeach
    </section>
</x-layouts.public>
