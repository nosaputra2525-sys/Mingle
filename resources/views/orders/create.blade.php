<x-layouts.public :title="'Pesan '.$service->title">
    <p class="text-sm"><a class="font-semibold text-brand-ink" href="{{ route('services.show', $service->slug) }}">← Kembali ke detail jasa</a></p>
    <h1 class="mt-2 text-3xl font-extrabold tracking-tight">Form Pemesanan</h1>

    <div class="mt-5 grid gap-6 lg:grid-cols-[minmax(0,1fr)_320px]">
        <form method="POST" action="{{ route('orders.store', $service->slug) }}" class="panel p-5" novalidate>
            @csrf
            <x-field name="customer_name" label="Nama lengkap" :value="$defaults['customer_name'] ?? null" autocomplete="name" required />
            <x-field name="customer_contact" label="Nomor kontak (WhatsApp)" type="tel" :value="$defaults['customer_contact'] ?? null" autocomplete="tel" hint="Dipakai penyedia untuk menghubungimu soal pekerjaan." required />
            <x-field name="customer_email" label="Email" type="email" :value="$defaults['customer_email'] ?? null" autocomplete="email" required />
            <div class="mb-4">
                <label for="job_details" class="block text-sm font-semibold">Detail pekerjaan</label>
                <textarea id="job_details" name="job_details" class="field mt-1" maxlength="2000" required @error('job_details') aria-invalid="true" @enderror>{{ old('job_details') }}</textarea>
                @error('job_details')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <x-field name="deadline" label="Deadline" type="date" min="{{ now()->toDateString() }}" required />
            <div class="hidden" aria-hidden="true"><label>Website<input name="website" tabindex="-1" autocomplete="off"></label></div>
            @error('website')<p class="field-error mb-3">{{ $message }}</p>@enderror
            <x-button type="submit" class="w-full">Kirim pesanan</x-button>
        </form>

        <aside>
            <x-glass-card strong class="lg:sticky lg:top-24">
                <small class="text-muted">Jasa dipesan</small>
                <h2 class="text-lg font-bold">{{ $service->title }}</h2>
                <p class="text-sm text-muted">{{ $service->provider->display_name }}</p>
                <div class="mt-3 flex items-center justify-between border-t border-line pt-3"><span>Harga</span><b class="text-lg">{{ \App\Support\Rupiah::format($service->price) }}</b></div>
                <p class="mt-3 text-xs text-muted">Harga dikunci saat pesanan dibuat. Setelah itu kamu mendapat kode pesanan dan instruksi transfer.</p>
                @guest<p class="mt-3 text-xs text-muted">Punya akun? <a class="font-semibold text-brand-ink" href="{{ route('login') }}">Masuk</a> agar formulir terisi otomatis dan pesanan tersimpan di riwayatmu.</p>@endguest
            </x-glass-card>
        </aside>
    </div>
</x-layouts.public>
