<x-layouts.guest :title="$meta['title']" :noindex="$meta['noindex']">
    <h1 class="text-2xl font-extrabold tracking-tight">{{ $meta['title'] }}</h1>
    <p class="mt-1 mb-5 text-sm text-muted">{{ $meta['subtitle'] }}</p>

    @if (session('status'))
        <p class="mb-4 rounded-xl px-4 py-3 text-sm font-semibold badge-ok" role="status">{{ session('status') }}</p>
    @endif

    <form method="POST" action="{{ route($meta['post']) }}" novalidate>
        @csrf
        <x-field name="email" label="Email" type="email" autocomplete="username" required autofocus />
        <x-field name="password" label="Password" type="password" autocomplete="current-password" required />

        @if ($meta['remember'])
            <label class="mb-4 flex items-center gap-2 text-sm"><input type="checkbox" name="remember" value="1"> Ingat saya di perangkat ini</label>
        @endif

        <x-button type="submit" class="w-full">Masuk</x-button>
    </form>

    <div class="mt-5 space-y-2 text-sm">
        <a class="font-semibold text-brand-ink" href="{{ route('password.request') }}">Lupa password?</a>
        @if ($meta['register'])
            <p class="text-muted">Belum punya akun? <a class="font-semibold text-brand-ink" href="{{ route('register') }}">Daftar sebagai customer</a></p>
            <p class="text-muted">Penyedia jasa? <a class="font-semibold text-brand-ink" href="{{ route('provider.login') }}">Masuk di sini</a></p>
        @endif
    </div>
</x-layouts.guest>
