<x-layouts.guest title="Atur ulang password">
    <h1 class="text-2xl font-extrabold tracking-tight">Atur ulang password</h1>
    <p class="mt-1 mb-5 text-sm text-muted">Pilih password baru, minimal 10 karakter dengan huruf dan angka.</p>

    <form method="POST" action="{{ route('password.update') }}" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-field name="email" label="Email" type="email" :value="$email" autocomplete="username" required />
        <x-field name="password" label="Password baru" type="password" autocomplete="new-password" required autofocus />
        <x-field name="password_confirmation" label="Ulangi password baru" type="password" autocomplete="new-password" required />
        <x-button type="submit" class="w-full">Simpan password</x-button>
    </form>
</x-layouts.guest>
