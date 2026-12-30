<x-layouts.guest title="Lupa password">
    <h1 class="text-2xl font-extrabold tracking-tight">Lupa password</h1>
    <p class="mt-1 mb-5 text-sm text-muted">Masukkan email akunmu. Kami kirim tautan untuk mengatur ulang password.</p>

    @if (session('status'))
        <p class="mb-4 rounded-xl px-4 py-3 text-sm font-semibold badge-ok" role="status">{{ session('status') }}</p>
    @endif

    <form method="POST" action="{{ route('password.email') }}" novalidate>
        @csrf
        <x-field name="email" label="Email" type="email" autocomplete="email" required autofocus />
        <x-button type="submit" class="w-full">Kirim tautan</x-button>
    </form>
    <p class="mt-5 text-sm"><a class="font-semibold text-brand-ink" href="{{ route('login') }}">Kembali ke halaman masuk</a></p>
</x-layouts.guest>
