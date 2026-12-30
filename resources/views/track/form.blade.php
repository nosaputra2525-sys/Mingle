<x-layouts.public title="Lacak Pesanan">
    <div class="mx-auto max-w-xl">
        <h1 class="text-3xl font-extrabold tracking-tight">Lacak Pesanan</h1>
        <p class="mt-1 text-muted">Masukkan kode pesanan, misalnya <b>MNG-7K2P9X</b>. Tidak perlu akun.</p>

        <form method="POST" action="{{ route('track.lookup') }}" class="glass mt-5 p-5" novalidate>
            @csrf
            <label for="code" class="block text-sm font-semibold">Kode pesanan</label>
            <input id="code" name="code" class="field mt-1 uppercase tracking-widest" value="{{ old('code') }}" maxlength="30" autocomplete="off" autocapitalize="characters" placeholder="MNG-XXXXXX" @error('code') aria-invalid="true" aria-describedby="code-error" @enderror>
            @error('code')<p id="code-error" class="field-error">{{ $message }}</p>@enderror
            <x-button type="submit" class="mt-4 w-full">Lacak</x-button>
        </form>
        <p class="mt-4 text-sm text-muted">Kode dikirim di halaman konfirmasi setelah kamu membuat pesanan. Punya akun? <a class="font-semibold text-brand-ink" href="{{ route('login') }}">Masuk</a> untuk melihat semua pesananmu.</p>
    </div>
</x-layouts.public>
