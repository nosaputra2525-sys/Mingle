<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>@include('partials.head', ['title' => ($title ?? 'Dashboard').' — Admin '.$siteName, 'noindex' => true])</head>
<body class="min-h-screen lg:flex">
    <aside id="sidebar" class="hidden w-full shrink-0 flex-col border-r border-line bg-surface lg:flex lg:w-64">
        <div class="flex items-center gap-3 border-b border-line px-4 py-4">
            @include('partials.logo')
            <span class="leading-tight">
                <span class="block font-display text-sm font-semibold">{{ $siteName }}</span>
                <span class="block text-xs text-muted">Admin Panel</span>
            </span>
        </div>
        <nav aria-label="Menu dashboard" class="flex-1 space-y-1 p-3">
            @foreach ($menu as $item)
                @php($active = request()->routeIs(...$item['match']))
                <a href="{{ route($item['route']) }}" @if ($active) aria-current="page" @endif
                   class="block rounded-lg px-3 py-2 text-sm {{ $active ? 'bg-brand text-brand-fg' : 'text-fg hover:bg-surface-2' }}">{{ $item['label'] }}</a>
            @endforeach
        </nav>
        <div class="border-t border-line p-4 text-sm">
            <p class="font-medium">{{ $user->name }}</p>
            <p class="mb-3 text-xs text-muted">{{ $user->role->label() }}</p>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn-ghost w-full">Keluar</button>
            </form>
        </div>
    </aside>

    <div class="flex min-w-0 flex-1 flex-col">
        <header class="flex items-center justify-between border-b border-line bg-surface px-4 py-3">
            <div class="flex items-center gap-3">
                <button type="button" data-sidebar-toggle aria-label="Buka menu" class="rounded-lg p-2 text-muted hover:text-fg lg:hidden">
                    <x-icon name="list-checks" class="size-5" />
                </button>
                <h1 class="font-display text-base font-semibold">{{ $title ?? 'Dashboard' }}</h1>
            </div>
            <div class="flex items-center gap-2">
                <x-theme-toggle />
                <a href="{{ route('home') }}" target="_blank" rel="noopener" class="text-sm text-muted hover:text-fg">Lihat Website</a>
            </div>
        </header>

        <main class="mx-auto w-full max-w-6xl flex-1 p-4 lg:p-6">
            <x-alert />
            @yield('content')
        </main>
    </div>
</body>
</html>
