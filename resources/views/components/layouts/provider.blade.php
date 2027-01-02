@props(['title' => 'Provider'])
@php
    $user = auth()->user();
    $waiting = $user->providerProfile->orders()->where('status', 'menunggu')->count();
    $tabs = [
        ['provider.dashboard', 'Dashboard', 'provider.dashboard', 0],
        ['provider.services.index', 'Jasa Saya', 'provider.services.*', 0],
        ['provider.orders.index', 'Pesanan', 'provider.orders.*', $waiting],
        ['provider.earnings', 'Pendapatan', 'provider.earnings', 0],
        ['provider.portfolio', 'Portofolio', 'provider.portfolio*', 0],
        ['provider.profile', 'Profil', 'provider.profile*', 0],
        ['account.settings', 'Akun & Password', 'account.settings*', 0],
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex,nofollow">
    <title>{{ $title }} · MINGLE Provider</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen">
<x-ambient />
<header class="glass site-header sticky top-3 z-20 mx-auto mt-3 max-w-6xl px-5 py-2.5">
    <div class="flex items-center gap-3">
        <a href="{{ route('provider.dashboard') }}" class="text-xl font-extrabold tracking-tight">MINGLE</a>
        <x-badge tone="brand">Provider</x-badge>
        <div class="ml-auto flex items-center gap-2">
            <a class="hidden text-sm font-semibold text-brand-ink sm:inline" href="{{ route('home') }}">Lihat situs</a>
            <span class="hidden text-sm text-ink-2 md:inline">{{ $user->name }}</span>
            <form method="POST" action="{{ route('logout') }}">@csrf<x-button type="submit" variant="ghost">Keluar</x-button></form>
        </div>
    </div>
</header>
<nav class="mx-auto mt-3 flex max-w-6xl gap-2 overflow-x-auto px-4 pb-1" aria-label="Menu provider" data-liquid-nav>
    @foreach ($tabs as [$route, $label, $pattern, $count])
        <a class="chip whitespace-nowrap" href="{{ route($route) }}" @if (request()->routeIs($pattern)) aria-current="true" @endif>{{ $label }}@if ($count)<span class="badge badge-brand ml-2">{{ $count }}</span>@endif</a>
    @endforeach
</nav>
<main class="mx-auto max-w-6xl px-4 py-6">
    <x-alert />
    {{ $slot }}
</main>
</body>
</html>
