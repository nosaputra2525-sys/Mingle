<x-layouts.staff title="Landing Page">
    <h1 class="text-3xl font-extrabold tracking-tight">Konten Landing Page</h1>
    <p class="mt-1 text-muted">Judul, deskripsi, kontak, media sosial, dan footer. Isi hanya informasi publik, jangan password atau kunci rahasia.</p>

    <form method="POST" action="{{ route('admin.landing.update') }}" class="panel mt-5 p-5" novalidate>
        @csrf @method('PUT')
        <x-field name="landing_badge" label="Lencana di atas judul" :value="$v['landing_badge']" />
        <div class="grid gap-x-4 sm:grid-cols-2">
            <x-field name="landing_title" label="Judul" :value="$v['landing_title']" required />
            <x-field name="landing_title_accent" label="Judul (baris berwarna)" :value="$v['landing_title_accent']" />
        </div>
        <div class="mb-4"><label for="landing_description" class="block text-sm font-semibold">Deskripsi</label><textarea id="landing_description" name="landing_description" class="field mt-1" maxlength="300">{{ old('landing_description', $v['landing_description']) }}</textarea>@error('landing_description')<p class="field-error">{{ $message }}</p>@enderror</div>
        <div class="grid gap-x-4 sm:grid-cols-3">
            <x-field name="contact_email" label="Email kontak" type="email" :value="$v['contact_email']" />
            <x-field name="social_instagram" label="Instagram" :value="$v['social_instagram']" hint="Contoh: @mingle.id" />
            <x-field name="social_tiktok" label="TikTok" :value="$v['social_tiktok']" hint="Contoh: @mingle.id" />
        </div>
        <x-field name="footer_text" label="Teks footer" :value="$v['footer_text']" />
        <x-field name="provider_form_url" label="Tautan Google Form pendaftaran provider (https)" type="url" :value="$v['provider_form_url']" />
        <x-button type="submit">Simpan</x-button>
    </form>
</x-layouts.staff>
