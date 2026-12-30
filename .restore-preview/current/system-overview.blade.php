<x-layouts.staff title="Ikhtisar Sistem">
    <h1 class="text-3xl font-extrabold tracking-tight">Ikhtisar Sistem</h1>
    <p class="mt-1 text-muted">Pemantauan teknis. Superadmin tidak memiliki akses ke operasi bisnis marketplace (moderasi, pembayaran).</p>

    <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-glass-card><small class="text-muted">Akun</small><p class="text-3xl font-extrabold tracking-tight">{{ $userCounts->sum() }}</p><p class="text-sm text-muted">{{ $inactive }} nonaktif</p></x-glass-card>
        <x-glass-card><small class="text-muted">Aktivitas 24 jam</small><p class="text-3xl font-extrabold tracking-tight">{{ $logs24h }}</p><p class="text-sm text-muted">catatan audit</p></x-glass-card>
        <x-glass-card><small class="text-muted">Antrean</small><p class="text-3xl font-extrabold tracking-tight">{{ $pendingJobs }}</p><p class="text-sm text-muted">{{ $failedJobs }} gagal</p></x-glass-card>
        <x-glass-card strong><small class="text-muted">Mode pemeliharaan</small><p class="text-3xl font-extrabold tracking-tight {{ $maintenance ? 'text-brand-ink' : '' }}">{{ $maintenance ? 'Aktif' : 'Mati' }}</p><p class="text-sm"><a class="font-semibold text-brand-ink" href="{{ route('system.config') }}">Ubah</a></p></x-glass-card>
    </div>

    <h2 class="mt-8 text-lg font-bold">Pemeriksaan kesehatan</h2>
    <div class="panel mt-2 divide-y divide-line">
        @foreach ($checks as $c)
            <div class="flex items-center justify-between gap-3 p-4"><div><b>{{ $c['label'] }}</b><p class="text-sm text-muted">{{ $c['detail'] }}</p></div><x-badge :tone="['ok' => 'ok', 'warn' => 'warn', 'bad' => 'bad'][$c['status']]">{{ ['ok' => 'Baik', 'warn' => 'Perhatian', 'bad' => 'Bermasalah'][$c['status']] }}</x-badge></div>
        @endforeach
    </div>

    <h2 class="mt-8 text-lg font-bold">Matriks hak akses</h2>
    <x-table class="mt-2">
        <thead><tr><th>Fitur</th><th>Customer</th><th>Provider</th><th>Admin</th><th>Superadmin</th></tr></thead>
        <tbody>
            @foreach ([['Katalog, pesan, lacak, ulasan, lapor', 1, 1, 1, 1], ['Akun customer (riwayat pesanan)', 1, 0, 0, 0], ['Kelola jasa, pesanan, pendapatan sendiri', 0, 1, 0, 0], ['Validasi provider, moderasi jasa, pembayaran, komisi, komplain, kategori, landing', 0, 0, 1, 0], ['Audit log (hanya-baca)', 0, 0, 1, 1], ['Role, konfigurasi, monitoring sistem', 0, 0, 0, 1]] as $row)
                <tr><td>{{ $row[0] }}</td>@for ($i = 1; $i <= 4; $i++)<td class="text-center">@if ($row[$i])<x-icon name="check" class="text-emerald-600" />@endif</td>@endfor</tr>
            @endforeach
        </tbody>
    </x-table>
</x-layouts.staff>
