<x-dynamic-component :component="$layout" title="Pengaturan Akun">
    <div class="ph flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-3xl font-extrabold tracking-tight">Pengaturan Akun</h1>
            <p class="mt-1 text-muted">Perbarui informasi dasar akun dan ubah password Anda.</p>
        </div>
        <x-button :href="route($user->role->homeRoute())" variant="ghost">Kembali</x-button>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <form method="POST" action="{{ route('account.settings.profile') }}" class="panel p-5" novalidate>
            @csrf
            @method('PUT')
            <h2 class="text-lg font-bold">Profil Saya</h2>
            <p class="mb-4 mt-1 text-sm text-muted">Email dan role dikelola sistem dan tidak dapat diubah langsung di sini.</p>

            <x-field name="name" label="Nama lengkap" :value="$user->name" autocomplete="name" required />
            <div class="mb-4">
                <label for="account-email" class="block text-sm font-semibold">Email</label>
                <input id="account-email" type="email" value="{{ $user->email }}" class="field mt-1 opacity-75" disabled readonly>
            </div>
            <x-field name="phone" label="Nomor kontak (opsional)" :value="$user->phone" autocomplete="tel" hint="Contoh: 081234567890" />

            <x-button type="submit">Simpan profil</x-button>
        </form>

        <form method="POST" action="{{ route('account.settings.password') }}" class="panel p-5" novalidate>
            @csrf
            @method('PUT')
            <h2 class="text-lg font-bold">Ganti Password</h2>
            <p class="mb-4 mt-1 text-sm text-muted">Minimal 10 karakter, mengandung huruf dan angka.</p>

            <x-field name="current_password" label="Password saat ini" type="password" autocomplete="current-password" required />
            <x-field name="password" label="Password baru" type="password" autocomplete="new-password" required />
            <x-field name="password_confirmation" label="Konfirmasi password baru" type="password" autocomplete="new-password" required />

            <x-button type="submit">Ubah password</x-button>
        </form>
    </div>
</x-dynamic-component>
