<x-layouts.guest title="Verifikasi email">
    <h1 class="text-2xl font-extrabold tracking-tight">Cek emailmu</h1>
    <p class="mt-1 mb-5 text-sm text-muted">Kami mengirim tautan verifikasi ke <b>{{ auth()->user()->email }}</b>. Klik tautan itu untuk mengaktifkan akunmu dan menghubungkan pesanan lama.</p>

    @if (session('status'))
        <p class="mb-4 rounded-xl px-4 py-3 text-sm font-semibold badge-ok" role="status">{{ session('status') }}</p>
    @endif

    <div class="flex flex-wrap gap-2">
        <form method="POST" action="{{ route('verification.send') }}">@csrf<x-button type="submit">Kirim ulang tautan</x-button></form>
        <form method="POST" action="{{ route('logout') }}">@csrf<x-button type="submit" variant="ghost">Keluar</x-button></form>
    </div>
</x-layouts.guest>
