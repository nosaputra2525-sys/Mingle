@props(['title' => null, 'description' => 'Marketplace jasa untuk mahasiswa dan warga Bandung.'])
@php($s = \App\Models\SiteSetting::cached())
@php($user = auth()->user())
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="description" content="{{ $description }}">
    <title>{{ $title ? $title.' · ' : '' }}MINGLE</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen">
<x-ambient />
<header class="glass site-header sticky top-3 z-20 mx-auto mt-3 max-w-6xl px-5 py-2.5">
    <div class="flex items-center gap-3">
        <a href="{{ route('home') }}" class="text-xl font-extrabold tracking-tight">MINGLE</a>
        <nav class="ml-4 hidden items-center gap-1 text-sm font-semibold md:flex" aria-label="Menu utama" data-liquid-nav>
            <a class="chip" href="{{ route('catalog') }}" @if(request()->routeIs('catalog','services.*','orders.create')) aria-current="true" @endif>Katalog</a>
            <a class="chip" href="{{ route('track') }}" @if(request()->routeIs('track','orders.show')) aria-current="true" @endif>Lacak Pesanan</a>
            <a class="chip" href="{{ route('providers.join') }}" @if(request()->routeIs('providers.join')) aria-current="true" @endif>Jadi Penyedia</a>
        </nav>
        <div class="ml-auto flex items-center gap-2">
            @if ($user)
                <x-button :href="route($user->role->homeRoute())" variant="ghost">Akun saya</x-button>
            @else
                <x-button :href="route('login')">Masuk</x-button>
            @endif
            <details class="relative md:hidden">
                <summary class="btn btn-ghost cursor-pointer list-none" aria-label="Buka menu">Menu</summary>
                <div class="panel absolute right-0 mt-2 grid w-56 gap-1 p-2 text-sm font-semibold">
                    <a class="rounded-lg px-3 py-2 hover:bg-brand-soft" href="{{ route('catalog') }}">Katalog</a>
                    <a class="rounded-lg px-3 py-2 hover:bg-brand-soft" href="{{ route('track') }}">Lacak Pesanan</a>
                    <a class="rounded-lg px-3 py-2 hover:bg-brand-soft" href="{{ route('providers.join') }}">Jadi Penyedia</a>
                </div>
            </details>
        </div>
    </div>
</header>

@if (($s['system.maintenance'] ?? '0') === '1')
    <p class="mx-auto mt-3 max-w-6xl rounded-xl px-4 py-2 text-center text-sm font-semibold badge-warn" role="status">Pemeliharaan sistem: pemesanan baru sementara dinonaktifkan.</p>
@endif
<main class="mx-auto max-w-6xl px-4 py-8">
    <x-alert />
    {{ $slot }}
</main>

<footer class="mx-auto mt-10 max-w-6xl px-4 pb-10 text-sm text-muted">
    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line pt-6">
        <p>{{ $s['footer.text'] ?? '© MINGLE · Connect. Collaborate. Grow.' }}</p>
        <p class="flex flex-wrap gap-x-4">
            @if (! empty($s['contact.email']))<span>{{ $s['contact.email'] }}</span>@endif
            @if (! empty($s['social.instagram']))<span>Instagram {{ $s['social.instagram'] }}</span>@endif
            @if (! empty($s['social.tiktok']))<span>TikTok {{ $s['social.tiktok'] }}</span>@endif
        </p>
    </div>
</footer>
</body>
</html>
