<x-layouts.staff title="Laporan Layanan">
    <h1 class="text-3xl font-extrabold tracking-tight">Laporan Layanan</h1>
    <p class="mt-1 text-muted">Identitas pelapor tidak pernah ditampilkan ke provider atau publik. Alamat pelapor hanya disimpan sebagai hash.</p>

    <div class="mt-5 flex flex-wrap gap-2">
        @foreach (['open' => 'Terbuka', 'resolved' => 'Ditindak', 'rejected' => 'Ditolak'] as $k => $l)
            <a class="chip" href="{{ route('admin.reports', ['status' => $k]) }}" @if ($status === $k) aria-current="true" @endif>{{ $l }}</a>
        @endforeach
    </div>

    <div class="panel mt-4 divide-y divide-line">
        @forelse ($reports as $r)
            <div class="flex flex-wrap items-start gap-3 p-4">
                <div class="min-w-0 flex-1">
                    <p class="font-bold">{{ $r->service->title }} <x-badge :tone="$r->status->tone()">{{ $r->status->label() }}</x-badge></p>
                    <p class="text-sm text-muted">{{ $r->service->provider->display_name }} · {{ $r->reason }} · pelapor: {{ $r->reporter_name ?: 'Anonim' }} · {{ $r->created_at->translatedFormat('j M Y, H.i') }}</p>
                    <p class="mt-2 whitespace-pre-line text-sm">{{ $r->description }}</p>
                    @if ($r->admin_note || $r->resolution_note)<p class="mt-2 rounded-xl px-3 py-2 text-sm badge-info">{{ $r->resolution_note ?: $r->admin_note }}</p>@endif
                </div>
                @if (in_array($r->status, [\App\Enums\ReportStatus::Pending, \App\Enums\ReportStatus::Reviewing], true))
                    <div class="flex min-w-64 flex-col gap-2">
                        @if ($r->status === \App\Enums\ReportStatus::Pending)
                            <form method="POST" action="{{ route('admin.reports.handle', $r->id) }}">@csrf<input type="hidden" name="to" value="reviewing"><x-button type="submit" variant="ghost" class="w-full">Tandai sedang ditinjau</x-button></form>
                        @endif
                        <details class="w-full">
                            <summary class="btn btn-danger inline-flex cursor-pointer list-none">Terbukti melanggar</summary>
                            <form method="POST" action="{{ route('admin.reports.handle', $r->id) }}" class="mt-2" novalidate>
                                @csrf<input type="hidden" name="to" value="resolved">
                                <textarea name="note" class="field" maxlength="1000" placeholder="Catatan penanganan (min. 10 karakter)" aria-label="Catatan penanganan"></textarea>
                                <label class="mt-2 flex items-start gap-2 text-xs"><input type="checkbox" name="deactivate" value="1" checked class="mt-0.5"> Nonaktifkan jasa ini sekarang</label>
                                <x-button type="submit" variant="danger" class="mt-2 w-full">Simpan tindakan</x-button>
                            </form>
                        </details>
                        <x-reason-form :action="route('admin.reports.handle', $r->id)" button="Tolak laporan" variant="ghost" name="note" :fields="['to' => 'rejected']" placeholder="Alasan laporan ditolak (min. 10 karakter)" />
                    </div>
                @endif
            </div>
        @empty
            <p class="p-8 text-center text-muted">Tidak ada laporan.</p>
        @endforelse
    </div>
    <div class="mt-4">{{ $reports->links() }}</div>
</x-layouts.staff>
