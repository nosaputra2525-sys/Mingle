@php
    $siteName = \App\Models\SiteSetting::get('site_name', 'HMSI UKRI');
    $tagline = \App\Models\SiteSetting::get('site_tagline', 'Himpunan Mahasiswa Sistem Informasi');
    $menu = collect(config('hmsi.public_menu'))->where('ready', true);
    // Di layar kecil, dropdown diratakan menjadi daftar biasa.
    $flatMenu = $menu->flatMap(fn ($item) => isset($item['children']) ? $item['children'] : [$item]);
    // Halaman anak dapat mengisi @section('title') dan @section('meta_description').
    $pageTitle = trim($__env->yieldContent('title'));
    $metaDescription = trim($__env->yieldContent('meta_description')) ?: \App\Models\SiteSetting::get('site_description');
    $footerText = \App\Models\SiteSetting::get('footer_text');
    // SEO: halaman anak dapat mengisi @section('og_image'), 'og_type', 'canonical', 'jsonld', 'noindex'.
    $ogImage = trim($__env->yieldContent('og_image')) ?: \App\Support\Seo::defaultImage();
    $ogType = trim($__env->yieldContent('og_type')) ?: 'website';
    $canonicalUrl = trim($__env->yieldContent('canonical')) ?: url()->current();
    $jsonLd = trim($__env->yieldContent('jsonld'));
    $noindex = trim($__env->yieldContent('noindex')) !== '';
    $socials = \App\Support\Socials::links();
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>@include('partials.head', ['title' => $pageTitle !== '' ? $pageTitle.' — '.$siteName : $siteName, 'ogImage' => $ogImage, 'ogType' => $ogType, 'canonicalUrl' => $canonicalUrl, 'jsonLd' => $jsonLd, 'noindex' => $noindex])</head>
<body class="flex min-h-screen flex-col">
    <header class="sticky top-0 z-40 border-b border-line bg-bg/75 backdrop-blur-xl">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3">
            <a href="{{ route('home') }}" class="flex items-center gap-3">
                @include('partials.logo')
                <span class="min-w-0 leading-tight">
                    <span class="block font-display text-sm font-bold text-fg">{{ $siteName }}</span>
                    <span class="hidden text-xs text-muted 2xl:block">{{ $tagline }}</span>
                </span>
            </a>
            <nav aria-label="Navigasi utama" class="ml-auto hidden flex-nowrap items-center gap-0.5 xl:flex">
                @foreach ($menu as $item)
                    @if (isset($item['children']))
                        @php($groupActive = collect($item['children'])->contains(fn ($child) => request()->routeIs(...($child['match'] ?? [$child['route']]))))
                        <div class="nav-group">
                            <button type="button" class="nav-link inline-flex cursor-pointer items-center gap-1" aria-haspopup="true" @if ($groupActive) aria-current="page" @endif>{{ $item['label'] }} @include('partials.icon', ['name' => 'chevron', 'class' => 'size-4'])</button>
                            <div class="nav-panel">
                                @foreach ($item['children'] as $child)
                                    @php($childActive = request()->routeIs(...($child['match'] ?? [$child['route']])))
                                    <a href="{{ route($child['route']) }}" @if ($childActive) aria-current="page" @endif class="nav-sub">{{ $child['label'] }}</a>
                                @endforeach
                            </div>
                        </div>
                    @else
                        @php($current = request()->routeIs(...($item['match'] ?? [$item['route']])))
                        <a href="{{ route($item['route']) }}" @if ($current) aria-current="page" @endif class="nav-link">{{ $item['label'] }}</a>
                    @endif
                @endforeach
            </nav>
            <div class="flex items-center gap-2">
                <x-theme-toggle />
                @auth
                    <a href="{{ route('admin.dashboard') }}" class="btn-ghost">Dashboard</a>
                @endauth
                <details class="relative xl:hidden">
                    <summary class="btn-ghost cursor-pointer list-none rounded-lg px-3 py-2 text-sm font-medium">Menu</summary>
                    <nav aria-label="Navigasi seluler" class="absolute right-0 mt-2 grid w-56 max-w-[calc(100vw-2rem)] gap-1 rounded-xl border border-line bg-panel p-2 shadow-lg">
                        @foreach ($flatMenu as $item)
                            @php($current = request()->routeIs(...($item['match'] ?? [$item['route']])))
                            <a href="{{ route($item['route']) }}" @if ($current) aria-current="page" @endif
                               class="rounded-lg px-3 py-2 text-sm {{ $current ? 'bg-surface-2 text-accent' : 'hover:bg-surface-2' }}">{{ $item['label'] }}</a>
                        @endforeach
                    </nav>
                </details>
            </div>
        </div>
    </header>

    <main class="flex-1">@yield('content')</main>

    <footer class="border-t border-line bg-surface">
        <div class="mx-auto max-w-6xl px-4 py-10 text-sm text-muted">
            <div class="flex flex-wrap items-start justify-between gap-8">
                <div class="max-w-md">
                    <p class="font-display text-lg font-bold text-fg">{{ $siteName }}</p>
                    <p>{{ $tagline }}</p>
                    @if ($footerText)<p class="mt-3 whitespace-pre-line">{{ $footerText }}</p>@endif
                </div>
                @if ($socials)
                    <ul class="flex flex-wrap gap-2" aria-label="Media sosial">
                        @foreach ($socials as $label => $url)
                            <li><a href="{{ $url }}" target="_blank" rel="noopener nofollow" class="btn-outline !px-4 !py-2 !text-sm">{{ $label }}</a></li>
                        @endforeach
                    </ul>
                @endif
            </div>
            <p class="mt-8 border-t border-line pt-4">&copy; {{ now()->year }} {{ $siteName }}</p>
        </div>
    </footer>
</body>
</html>
