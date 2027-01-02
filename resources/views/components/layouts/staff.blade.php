@props(['title' => 'Admin'])
@php
    $user = auth()->user();
    $isSuper = $user->role === \App\Enums\Role::Superadmin;
    if ($isSuper) {
        $tabs = [
            ['system.overview', 'Ikhtisar', 'system.overview', 0],
            ['system.users', 'Pengguna & Role', 'system.users', 0],
            ['system.config', 'Konfigurasi', 'system.config', 0],
            ['audit', 'Audit Log', 'audit', 0],
            ['account.settings', 'Akun Saya', 'account.settings*', 0],
        ];
    } else {
        $n = [
            'prov' => \App\Models\ProviderProfile::where('verification_status', 'pending')->count(),
            'svc' => \App\Models\Service::where('status', 'pending')->count(),
            'rep' => \App\Models\ServiceReport::whereIn('status', ['pending', 'reviewing'])->count(),
            'pay' => \App\Models\Payment::where('status', 'pending')->whereNotNull('claimed_at')->count(),
            'cmp' => \App\Models\Complaint::whereIn('status', ['baru', 'diproses'])->count(),
        ];
        $tabs = [
            ['admin.dashboard', 'Dashboard', 'admin.dashboard', 0],
            ['admin.providers', 'Provider', 'admin.providers*', $n['prov']],
            ['admin.services', 'Moderasi Jasa', 'admin.services*', $n['svc']],
            ['admin.reports', 'Laporan Layanan', 'admin.reports*', $n['rep']],
            ['admin.orders', 'Pesanan', 'admin.orders*', 0],
            ['admin.payments', 'Pembayaran', 'admin.payments*', $n['pay']],
            ['admin.commissions', 'Komisi', 'admin.commissions', 0],
            ['admin.complaints', 'Komplain', 'admin.complaints*', $n['cmp']],
            ['admin.categories', 'Kategori', 'admin.categories*', 0],
            ['admin.analytics', 'Laporan', 'admin.analytics', 0],
            ['admin.landing', 'Landing Page', 'admin.landing*', 0],
            ['admin.users', 'Akun', 'admin.users*', 0],
            ['audit', 'Audit Log', 'audit', 0],
            ['account.settings', 'Akun Saya', 'account.settings*', 0],
        ];
    }
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex,nofollow">
    <title>{{ $title }} · MINGLE {{ $isSuper ? 'Sistem' : 'Admin' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen">
<x-ambient />
<header class="glass site-header sticky top-3 z-20 mx-auto mt-3 max-w-6xl px-5 py-2.5">
    <div class="flex items-center gap-3">
        <a href="{{ route($user->role->homeRoute()) }}" class="text-xl font-extrabold tracking-tight">MINGLE</a>
        <x-badge tone="brand">{{ $user->role->label() }}</x-badge>
        <div class="ml-auto flex items-center gap-2">
            <span class="hidden text-sm text-ink-2 md:inline">{{ $user->name }}</span>
            <form method="POST" action="{{ route('logout') }}">@csrf<x-button type="submit" variant="ghost">Keluar</x-button></form>
        </div>
    </div>
</header>
<nav class="mx-auto mt-3 flex max-w-6xl gap-2 overflow-x-auto px-4 pb-1" aria-label="Menu {{ $isSuper ? 'sistem' : 'admin' }}" data-liquid-nav>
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
