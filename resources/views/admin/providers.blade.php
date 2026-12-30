<x-layouts.staff title="Provider">
    <h1 class="text-3xl font-extrabold tracking-tight">Provider</h1>
    <p class="mt-1 text-muted">Catat calon provider dari Google Form, periksa datanya, lalu setujui atau tolak. Provider menerima tautan untuk membuat password sendiri.</p>

    <details class="panel mt-5 p-5" @if ($errors->any()) open @endif>
        <summary class="cursor-pointer font-bold">+ Catat calon provider</summary>
        <form method="POST" action="{{ route('admin.providers.store') }}" class="mt-4 grid gap-x-4 sm:grid-cols-2" novalidate>
            @csrf
            <x-field name="name" label="Nama lengkap" required />
            <x-field name="email" label="Email" type="email" required />
            <div class="mb-4"><label for="provider_type" class="block text-sm font-semibold">Tipe</label><select id="provider_type" name="provider_type" class="field mt-1"><option value="student">Mahasiswa</option><option value="non_student">Non-mahasiswa</option></select>@error('provider_type')<p class="field-error">{{ $message }}</p>@enderror</div>
            <x-field name="university" label="Kampus (jika mahasiswa)" />
            <x-field name="nim" label="NIM (jika mahasiswa)" />
            <x-field name="skills" label="Keahlian" hint="Pisahkan dengan koma" />
            <div class="sm:col-span-2"><x-button type="submit">Catat</x-button></div>
        </form>
    </details>

    <div class="mt-5 flex flex-wrap gap-2">
        <a class="chip" href="{{ route('admin.providers') }}" @if (! $status) aria-current="true" @endif>Semua</a>
        @foreach (['pending' => 'Menunggu', 'approved' => 'Terverifikasi', 'rejected' => 'Ditolak'] as $k => $l)
            <a class="chip" href="{{ route('admin.providers', ['status' => $k]) }}" @if ($status === $k) aria-current="true" @endif>{{ $l }} ({{ $counts[$k] ?? 0 }})</a>
        @endforeach
    </div>

    <div class="panel mt-4 divide-y divide-line">
        @forelse ($profiles as $p)
            <div class="flex flex-wrap items-start gap-3 p-4">
                <div class="min-w-0 flex-1">
                    <p class="font-bold">{{ $p->display_name }} <x-badge :tone="$p->verification_status->tone()">{{ $p->verification_status->label() }}</x-badge> @if ($p->verification_status === \App\Enums\VerificationStatus::Approved && ! $p->user->is_active)<x-badge tone="bad">Akun nonaktif</x-badge>@endif</p>
                    <p class="text-sm text-muted">{{ $p->user->email }} · {{ $p->provider_type->label() }}@if ($p->university) · {{ $p->university }}@endif @if ($p->nim) · NIM {{ $p->nim }}@endif</p>
                    @if ($p->rejection_reason)<p class="mt-1 text-sm text-muted">Alasan penolakan: {{ $p->rejection_reason }}</p>@endif
                </div>
                <div class="flex min-w-60 flex-col gap-2">
                    @if (in_array($p->verification_status, [\App\Enums\VerificationStatus::Pending, \App\Enums\VerificationStatus::Rejected], true))
                        <form method="POST" action="{{ route('admin.providers.approve', $p->id) }}">@csrf<x-button type="submit">Setujui</x-button></form>
                    @endif
                    @if ($p->verification_status === \App\Enums\VerificationStatus::Pending)
                        <x-reason-form :action="route('admin.providers.reject', $p->id)" button="Tolak" placeholder="Alasan penolakan (min. 10 karakter)" />
                    @endif
                    @if ($p->verification_status === \App\Enums\VerificationStatus::Approved)
                        <form method="POST" action="{{ route('admin.providers.toggle', $p->id) }}">@csrf<x-button type="submit" variant="{{ $p->user->is_active ? 'danger' : 'ghost' }}">{{ $p->user->is_active ? 'Nonaktifkan akun' : 'Aktifkan akun' }}</x-button></form>
                    @endif
                </div>
            </div>
        @empty
            <p class="p-8 text-center text-muted">Tidak ada provider.</p>
        @endforelse
    </div>
    <div class="mt-4">{{ $profiles->links() }}</div>
</x-layouts.staff>
