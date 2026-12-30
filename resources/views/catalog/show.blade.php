<x-layouts.public :title="$service->title" :description="\Illuminate\Support\Str::limit($service->description, 150)">
    <p class="text-sm text-muted"><a class="font-semibold text-brand-ink" href="{{ route('catalog') }}">Katalog</a> / {{ $service->category->name }}</p>

    <div class="mt-4 grid gap-6 lg:grid-cols-[minmax(0,1fr)_340px]">
        <div>
            <div class="cover h-48 rounded-[18px] text-8xl sm:h-64" data-tone="{{ $service->category->tone() }}" aria-hidden="true">{{ mb_substr($service->title, 0, 1) }}</div>
            <h1 class="mt-5 text-3xl font-extrabold tracking-tight">{{ $service->title }}</h1>
            <p class="mt-2 flex flex-wrap items-center gap-x-3 text-muted">
                <x-stars :value="$service->reviews_avg_rating" :count="$service->reviews_count" />
                <span>Estimasi {{ $service->estimated_days }} hari</span>
            </p>
            <p class="mt-4 whitespace-pre-line">{{ $service->description }}</p>

            <h2 class="mt-8 text-lg font-bold">Penyedia</h2>
            <x-glass-card class="mt-2">
                @if ($service->provider->photo_media_id)<img src="{{ route('media.show', $service->provider->photo_media_id) }}" alt="Foto {{ $service->provider->display_name }}" class="mb-3 h-16 w-16 rounded-full object-cover" loading="lazy">@endif
                <div class="flex flex-wrap items-center gap-2"><b>{{ $service->provider->display_name }}</b><x-badge tone="ok">Terverifikasi</x-badge></div>
                <p class="text-sm text-muted">{{ $service->provider->provider_type->label() }}@if ($service->provider->university) · {{ $service->provider->university }}@endif · Bandung</p>
                @if ($service->provider->bio)<p class="mt-2 text-sm">{{ $service->provider->bio }}</p>@endif
                @if (! empty($service->provider->skills))
                    <p class="mt-3 flex flex-wrap gap-2">@foreach ($service->provider->skills as $skill)<x-badge>{{ $skill }}</x-badge>@endforeach</p>
                @endif
            </x-glass-card>

            @if ($portfolio->isNotEmpty())
                <h2 class="mt-8 text-lg font-bold">Portofolio</h2>
                <div class="mt-2 grid gap-3 sm:grid-cols-2">
                    @foreach ($portfolio as $item)
                        <div class="panel overflow-hidden">
                            @if ($item->media_id)<img src="{{ route('media.show', $item->media_id) }}" alt="{{ $item->title }}" class="h-40 w-full object-cover" loading="lazy">@endif
                            <div class="p-4"><b class="text-sm">{{ $item->title }}</b>@if ($item->caption)<p class="text-sm text-muted">{{ $item->caption }}</p>@endif</div>
                        </div>
                    @endforeach
                </div>
            @endif

            <h2 class="mt-8 text-lg font-bold">Ulasan ({{ $service->reviews_count }})</h2>
            <div class="panel mt-2 divide-y divide-line">
                @forelse ($reviews as $r)
                    <div class="p-4">
                        <p><b>{{ \Illuminate\Support\Str::before($r->order->customer_name, ' ') }}</b> <span class="text-brand-ink" aria-label="{{ $r->rating }} dari 5">{{ str_repeat('★', $r->rating) }}</span></p>
                        @if ($r->comment)<p class="text-sm">{{ $r->comment }}</p>@endif
                    </div>
                @empty
                    <p class="p-4 text-muted">Belum ada ulasan.</p>
                @endforelse
            </div>
        </div>

        <aside class="lg:sticky lg:top-24 lg:self-start">
            <x-glass-card strong>
                <small class="text-muted">Mulai dari</small>
                <p class="text-3xl font-extrabold tracking-tight">{{ \App\Support\Rupiah::format($service->price) }} <small class="text-sm font-normal text-muted">/ {{ $service->unit }}</small></p>
                <p class="mt-1 text-sm text-muted">Tanpa akun. Kode pesanan dibuat setelah form dikirim.</p>
                <x-button class="mt-4 w-full" :href="route('orders.create', $service->slug)">Pesan Sekarang</x-button>

                <details class="mt-4 text-sm" @if ($errors->has('description') || $errors->has('reason')) open @endif>
                    <summary class="cursor-pointer font-semibold text-brand-ink">Laporkan layanan ini</summary>
                    <form method="POST" action="{{ route('services.report', $service->slug) }}" class="mt-3" novalidate>
                        @csrf
                        <label class="block text-sm font-semibold" for="reason">Alasan</label>
                        <select id="reason" name="reason" class="field mt-1">
                            @foreach ($reasons as $reason)<option value="{{ $reason }}" @selected(old('reason') === $reason)>{{ $reason }}</option>@endforeach
                        </select>
                        <label class="mt-3 block text-sm font-semibold" for="description">Keterangan</label>
                        <textarea id="description" name="description" class="field mt-1" maxlength="2000">{{ old('description') }}</textarea>
                        @error('description')<p class="field-error">{{ $message }}</p>@enderror
                        <label class="mt-3 block text-sm font-semibold" for="reporter_name">Nama (opsional)</label>
                        <input id="reporter_name" name="reporter_name" class="field mt-1" maxlength="100" value="{{ old('reporter_name') }}">
                        <div class="hidden" aria-hidden="true"><label>Website<input name="website" tabindex="-1" autocomplete="off"></label></div>
                        <p class="mt-2 text-xs text-muted">Identitasmu tidak ditampilkan ke penyedia maupun publik.</p>
                        <x-button type="submit" variant="ghost" class="mt-3 w-full">Kirim laporan</x-button>
                    </form>
                </details>
            </x-glass-card>
        </aside>
    </div>
</x-layouts.public>
