<x-layouts.staff title="Konfigurasi">
    <h1 class="text-3xl font-extrabold tracking-tight">Konfigurasi Sistem</h1>
    <p class="mt-1 text-muted">Hanya pengaturan teknis non-rahasia. Rahasia (APP_KEY, kata sandi database) tetap di file .env server dan tidak pernah tampil di sini.</p>

    <form method="POST" action="{{ route('system.config.update') }}" class="panel mt-5 p-5">
        @csrf @method('PUT')
        <label class="flex items-start gap-3"><input type="checkbox" name="maintenance" value="1" class="mt-1" @checked($maintenance)><span><b>Mode pemeliharaan</b><br><span class="text-sm font-normal text-muted">Menonaktifkan pembuatan pesanan baru. Katalog, pelacakan, dan dashboard tetap berjalan.</span></span></label>
        <x-button type="submit" class="mt-4">Simpan</x-button>
    </form>

    <x-glass-card class="mt-6"><b>Komisi platform</b><p class="text-sm text-muted">{{ $commission }}% dari harga jasa (nilai ini dikunci di kode dan disalin ke tiap pesanan saat lunas). Perubahan tarif dilakukan lewat revisi SRS dan rilis, bukan lewat form.</p></x-glass-card>
</x-layouts.staff>
