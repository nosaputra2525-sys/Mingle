<x-layouts.provider title="Profil">
    <h1 class="text-3xl font-extrabold tracking-tight">Profil</h1>
    <p class="mt-1 text-muted">Data ini tampil di halaman jasamu. NIM dan kontak tidak ditampilkan ke publik.</p>

    <div class="mt-5 grid gap-6 lg:grid-cols-[minmax(0,1fr)_320px]">
        <form method="POST" action="{{ route('provider.profile.update') }}" enctype="multipart/form-data" class="panel p-5" novalidate>
            @csrf @method('PUT')
            <x-field name="display_name" label="Nama tampilan" :value="$profile->display_name" required />
            <div class="mb-4">
                <label for="bio" class="block text-sm font-semibold">Bio</label>
                <textarea id="bio" name="bio" class="field mt-1" maxlength="1000">{{ old('bio', $profile->bio) }}</textarea>
                @error('bio')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <x-field name="skills" label="Keahlian" :value="implode(', ', $profile->skills ?? [])" hint="Pisahkan dengan koma, maksimal 8. Contoh: Logo, Branding, Poster" />
            <div class="grid gap-x-4 sm:grid-cols-2">
                <x-field name="university" label="Kampus" :value="$profile->university" />
                <x-field name="nim" label="NIM" :value="$profile->nim" />
            </div>
            <x-field name="contact" label="Kontak (tidak ditampilkan publik)" :value="$profile->contact" />
            <div class="mb-4">
                <label for="photo" class="block text-sm font-semibold">Foto profil</label>
                <input id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp" class="field mt-1 h-auto py-2" @error('photo') aria-invalid="true" @enderror>
                @error('photo')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <x-button type="submit">Simpan profil</x-button>
        </form>

        <aside>
            <x-glass-card strong>
                @if ($profile->photo)<img src="{{ route('media.show', $profile->photo->id) }}" alt="Foto {{ $profile->display_name }}" class="mb-3 h-32 w-32 rounded-full object-cover">@endif
                <b>{{ $profile->display_name }}</b>
                <p class="text-sm text-muted">{{ $profile->provider_type->label() }} · <x-badge tone="ok">Terverifikasi</x-badge></p>
                <p class="mt-3 text-xs text-muted">Tipe provider dan status verifikasi diatur Admin.</p>
            </x-glass-card>
        </aside>
    </div>
</x-layouts.provider>
