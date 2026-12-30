@props(['service'])
<article class="glass card-link relative flex flex-col overflow-hidden" data-reveal>
    <div class="cover h-32 text-6xl" data-tone="{{ $service->category->tone() }}" aria-hidden="true">{{ mb_substr($service->title, 0, 1) }}</div>
    <div class="flex flex-1 flex-col gap-2 p-4">
        <p class="text-xs font-semibold text-brand-ink">{{ $service->category->name }}</p>
        <h3 class="text-base font-bold leading-snug">
            <a class="after:absolute after:inset-0" href="{{ route('services.show', $service->slug) }}">{{ $service->title }}</a>
        </h3>
        <p class="text-sm text-muted">{{ $service->provider->display_name }}@if ($service->provider->university) · {{ $service->provider->university }}@endif</p>
        <x-stars :value="$service->reviews_avg_rating" :count="$service->reviews_count" />
        <p class="mt-auto pt-2 text-sm text-muted">Mulai dari <b class="text-base text-ink">{{ \App\Support\Rupiah::format($service->price) }}</b> / {{ $service->unit }}</p>
    </div>
</article>
