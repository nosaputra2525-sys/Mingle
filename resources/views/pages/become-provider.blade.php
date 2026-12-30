@php($s = \App\Models\SiteSetting::cached())
<x-layouts.public title="Jadi Penyedia Jasa">
    <div class="mx-auto max-w-3xl">
        <x-badge tone="brand">Untuk mahasiswa dan warga Bandung</x-badge>
        <h1 class="mt-3 text-4xl font-extrabold tracking-tight">Tawarkan keahlianmu di MINGLE</h1>
        <p class="mt-2 text-lg text-muted">Desain, les privat, dokumentasi, bersih-bersih, titip antar, dan banyak lagi, selama sesuai kebijakan MINGLE.</p>

        <ol class="mt-6 grid gap-3">
            @foreach ([['Ikuti Instagram atau TikTok MINGLE', trim(($s['social.instagram'] ?? '@mingle.id').' · '.($s['social.tiktok'] ?? '@mingle.id'), ' ·')], ['Isi Google Form pendaftaran', 'Admin menerima datamu dan memeriksanya.'], ['Admin memvalidasi dan mengaktifkan akun', 'Kamu mendapat akses masuk lewat email.'], ['Lengkapi profil dan ajukan jasa', 'Jasa tampil di katalog setelah disetujui Admin.']] as $i => [$t, $d])
                <li class="panel flex gap-3 p-4"><span class="badge badge-brand h-7 w-7 shrink-0 justify-center">{{ $i + 1 }}</span><span><b>{{ $t }}</b><br><span class="text-sm text-muted">{{ $d }}</span></span></li>
            @endforeach
        </ol>

        <x-glass-card class="mt-6">
            <h2 class="text-lg font-bold">Yang tidak diperbolehkan</h2>
            <p class="mt-1 text-sm text-muted">Joki tugas, skripsi, ujian, dan absensi; penipuan atau pemalsuan; peretasan ilegal; barang atau jasa terlarang; serta layanan yang membahayakan atau merugikan pihak lain. Layanan seperti bimbingan skripsi atau jastip boleh untuk pendampingan dan barang legal.</p>
        </x-glass-card>

        <p class="mt-6 flex flex-wrap gap-2">
            @if (! empty($s['provider.form_url']))<x-button :href="$s['provider.form_url']" rel="noopener noreferrer">Buka Google Form</x-button>@endif
            <x-button :href="route('provider.login')" variant="ghost">Sudah punya akun? Masuk</x-button>
        </p>
    </div>
</x-layouts.public>
