@props(['tabs' => [], 'label' => 'Navigasi', 'placement' => 'side'])
@if ($placement === 'admin-slider')
    <details class="group relative ml-auto shrink-0" data-header-menu data-menu-placement="side">
        <summary class="btn btn-ghost flex cursor-pointer list-none items-center gap-2 whitespace-nowrap [&::-webkit-details-marker]:hidden">
            {{ $label }}
            <x-icon name="caret-down" class="size-4 transition-transform group-open:rotate-180" />
        </summary>
        <div data-menu-panel class="absolute right-full top-1/2 z-30 mr-2 w-[min(58rem,calc(100vw-1.5rem))] rounded-2xl border border-line bg-panel p-3 shadow-xl">
            <div class="admin-menu-scroll max-w-full overflow-x-auto overscroll-x-contain scroll-smooth pb-2">
                <div class="flex w-max items-center gap-2">
                    <nav class="flex items-center gap-1.5" aria-label="{{ $label }}">
                        @foreach ($tabs as [$route, $tabLabel, $pattern, $count])
                            <a class="chip shrink-0 whitespace-nowrap text-xs sm:text-sm" href="{{ route($route) }}" @if (request()->routeIs($pattern)) aria-current="true" @endif>
                                {{ $tabLabel }}
                                @if ($count)<span class="badge badge-brand ml-1">{{ $count }}</span>@endif
                            </a>
                        @endforeach
                    </nav>
                    <form class="shrink-0" method="POST" action="{{ route('logout') }}">
                        @csrf
                        <x-button type="submit" variant="ghost">Keluar</x-button>
                    </form>
                </div>
            </div>
        </div>
    </details>
@elseif ($placement === 'logout-only')
    <details class="group relative ml-auto shrink-0" data-header-menu data-menu-placement="below">
        <summary class="btn btn-ghost flex cursor-pointer list-none items-center gap-2 whitespace-nowrap [&::-webkit-details-marker]:hidden">
            {{ $label }}
            <x-icon name="caret-down" class="size-4 transition-transform group-open:rotate-180" />
        </summary>
        <div data-menu-panel class="absolute right-0 top-full z-30 mt-2 w-40 rounded-2xl border border-line bg-panel p-2 shadow-xl">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <x-button class="w-full justify-center" type="submit" variant="ghost">Keluar</x-button>
            </form>
        </div>
    </details>
@else
<details class="group relative ml-auto shrink-0" data-header-menu data-menu-placement="{{ $placement }}">
    <summary class="btn btn-ghost flex cursor-pointer list-none items-center gap-2 [&::-webkit-details-marker]:hidden">
        {{ $label }}
        <x-icon name="caret-down" class="size-4 transition-transform group-open:rotate-180" />
    </summary>
    @if ($placement === 'grid-side')
        <div data-menu-panel class="absolute right-full top-1/2 z-30 mr-2 w-[min(40rem,calc(100vw-1.5rem))] rounded-2xl border border-line bg-panel p-3 shadow-xl">
            <div class="admin-menu-scroll max-w-full overflow-x-auto pb-2">
                <nav class="grid min-w-[56rem] grid-cols-4 gap-2" aria-label="{{ $label }}">
                    @foreach ($tabs as [$route, $tabLabel, $pattern, $count])
                        <a class="chip min-h-11 w-full justify-between text-sm" href="{{ route($route) }}" @if (request()->routeIs($pattern)) aria-current="true" @endif>
                            <span>{{ $tabLabel }}</span>
                            @if ($count)<span class="badge badge-brand ml-1">{{ $count }}</span>@endif
                        </a>
                    @endforeach
                    <form class="w-full" method="POST" action="{{ route('logout') }}">
                        @csrf
                        <x-button class="min-h-11 w-full justify-center" type="submit" variant="ghost">Keluar</x-button>
                    </form>
                </nav>
            </div>
            <p class="px-1 pt-1 text-xs text-muted">Geser ke kiri atau kanan untuk melihat semua menu.</p>
        </div>
    @elseif ($placement === 'below')
        <div data-menu-panel class="absolute right-0 top-full z-30 mt-2 grid max-h-[calc(100vh-5rem)] w-[min(30rem,calc(100vw-1.5rem))] grid-cols-2 gap-1 overflow-y-auto rounded-2xl border border-line bg-panel p-2 shadow-xl">
            <nav class="col-span-2 grid grid-cols-2 gap-1" aria-label="{{ $label }}">
                @foreach ($tabs as [$route, $tabLabel, $pattern, $count])
                    <a class="chip w-full justify-between text-sm" href="{{ route($route) }}" @if (request()->routeIs($pattern)) aria-current="true" @endif>
                        {{ $tabLabel }}
                        @if ($count)<span class="badge badge-brand">{{ $count }}</span>@endif
                    </a>
                @endforeach
            </nav>
            <form class="col-span-2 mt-1 border-t border-line pt-2" method="POST" action="{{ route('logout') }}">
                @csrf
                <x-button class="w-full justify-center" type="submit" variant="ghost">Keluar</x-button>
            </form>
        </div>
    @else
        <div data-menu-panel class="absolute right-full top-1/2 z-30 mr-2 flex w-max max-w-[calc(100vw-1.5rem)] items-center gap-2 overflow-x-auto rounded-2xl border border-line bg-panel p-2 shadow-xl">
            <nav class="flex items-center gap-2" aria-label="{{ $label }}">
                @foreach ($tabs as [$route, $tabLabel, $pattern, $count])
                    <a class="chip shrink-0 whitespace-nowrap" href="{{ route($route) }}" @if (request()->routeIs($pattern)) aria-current="true" @endif>
                        {{ $tabLabel }}
                        @if ($count)<span class="badge badge-brand ml-2">{{ $count }}</span>@endif
                    </a>
                @endforeach
            </nav>
            <form class="shrink-0" method="POST" action="{{ route('logout') }}">
                @csrf
                <x-button type="submit" variant="ghost">Keluar</x-button>
            </form>
        </div>
    @endif
</details>
@endif
