@props(['title' => 'MINGLE', 'noindex' => false])
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    @if ($noindex)<meta name="robots" content="noindex,nofollow">@endif
    <title>{{ $title }} · MINGLE</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen">
<x-ambient />
<header class="glass site-header sticky top-3 z-10 mx-auto mt-3 flex max-w-5xl flex-wrap items-center gap-x-4 gap-y-2 px-5 py-3">
    <b class="text-xl font-extrabold tracking-tight">MINGLE</b>
    <x-badge tone="brand">{{ auth()->user()->role->label() }}</x-badge>
    <div class="ml-auto flex items-center gap-3">
        <span class="hidden text-sm text-ink-2 sm:inline">{{ auth()->user()->name }}</span>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <x-button type="submit" variant="ghost">Keluar</x-button>
        </form>
    </div>
</header>
<main class="mx-auto max-w-5xl px-4 py-8">
    @if (session('status'))
        <p class="mb-4 rounded-xl px-4 py-3 text-sm font-semibold badge-ok" role="status">{{ session('status') }}</p>
    @endif
    {{ $slot }}
</main>
</body>
</html>
