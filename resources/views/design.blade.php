<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>MINGLE · Design tokens</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<header class="glass sticky top-3 z-10 mx-auto mt-3 flex max-w-5xl items-center gap-6 px-5 py-3">
    <b class="text-xl font-extrabold tracking-tight">MINGLE</b>
    <nav class="hidden gap-4 text-sm font-semibold text-ink-2 sm:flex"><a href="#">Beranda</a><a href="#">Katalog</a><a href="#">Lacak Pesanan</a></nav>
    <x-button class="ml-auto" href="#">Masuk</x-button>
</header>

<main class="mx-auto max-w-5xl space-y-8 px-4 py-10">
    <section>
        <x-badge tone="brand">Dikerjakan penyedia terverifikasi di Bandung</x-badge>
        <h1 class="mt-3 text-5xl font-extrabold tracking-tight">Temukan jasa yang <span class="text-brand-ink">kamu butuhkan!</span></h1>
        <p class="mt-3 max-w-xl text-muted">Pesan tanpa akun, lacak dengan satu kode pesanan.</p>
    </section>

    <section class="grid gap-4 md:grid-cols-3">
        <x-glass-card>
            <small class="text-muted">Mulai dari</small>
            <div class="text-3xl font-extrabold tracking-tight">{{ \App\Support\Rupiah::format(450000) }}</div>
            <p class="mt-2 text-sm text-muted">Komisi 3% = {{ \App\Support\Rupiah::format(450000 * 0.03) }}</p>
            <div class="mt-4 flex gap-2"><x-button>Pesan sekarang</x-button><x-button variant="ghost">Laporkan</x-button></div>
        </x-glass-card>
        <x-glass-card strong>
            <h3 class="font-bold">Status jasa</h3>
            <div class="mt-3 flex flex-wrap gap-2">
                @foreach (\App\Enums\ServiceStatus::cases() as $s)<x-badge :tone="$s->tone()">{{ $s->label() }}</x-badge>@endforeach
            </div>
            <h3 class="mt-4 font-bold">Status pesanan</h3>
            <div class="mt-3 flex flex-wrap gap-2">
                @foreach (\App\Enums\OrderStatus::cases() as $s)<x-badge :tone="$s->tone()">{{ $s->label() }}</x-badge>@endforeach
            </div>
        </x-glass-card>
        <div class="panel p-5">
            <label class="text-sm font-semibold" for="nama">Nama lengkap</label>
            <input id="nama" class="field mt-1" placeholder="Contoh: Alya Putri">
            <label class="mt-3 block text-sm font-semibold" for="det">Detail pekerjaan</label>
            <textarea id="det" class="field mt-1" aria-invalid="true"></textarea>
            <p class="field-error">Jelaskan pekerjaan minimal 10 karakter.</p>
        </div>
    </section>

    <x-table>
        <thead><tr><th>Kode</th><th>Jasa</th><th>Status</th><th class="text-right">Harga</th></tr></thead>
        <tbody>
            <tr><td>MNG-9KD2WM</td><td>Les Privat Matematika</td><td><x-badge tone="brand">Dikerjakan</x-badge></td><td class="text-right">{{ \App\Support\Rupiah::format(100000) }}</td></tr>
            <tr><td>MNG-4HT8QD</td><td>Desain Poster Kreatif</td><td><x-badge tone="warn">Menunggu</x-badge></td><td class="text-right">{{ \App\Support\Rupiah::format(50000) }}</td></tr>
        </tbody>
    </x-table>
</main>
</body>
</html>
