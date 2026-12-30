<x-layouts.guest title="Daftar akun">
    <h1 class="text-2xl font-extrabold tracking-tight">Buat akun customer</h1>
    <p class="mt-1 mb-5 text-sm text-muted">Opsional. Dengan akun, riwayat pesananmu tersimpan di satu tempat. Pesanan lama dengan email yang sama ikut terhubung setelah email diverifikasi.</p>

    <form method="POST" action="{{ route('register.store') }}" novalidate>
        @csrf
        <x-field name="name" label="Nama lengkap" autocomplete="name" required autofocus />
        <x-field name="email" label="Email" type="email" autocomplete="email" required />
        <x-field name="phone" label="Nomor WhatsApp (opsional)" type="tel" autocomplete="tel" />
        <x-field name="password" label="Password" type="password" autocomplete="new-password" hint="Minimal 10 karakter, mengandung huruf dan angka." required />
        <x-field name="password_confirmation" label="Ulangi password" type="password" autocomplete="new-password" required />
        <x-button type="submit" class="w-full">Daftar</x-button>
    </form>

    <p class="mt-5 text-sm text-muted">Sudah punya akun? <a class="font-semibold text-brand-ink" href="{{ route('login') }}">Masuk</a></p>
</x-layouts.guest>
