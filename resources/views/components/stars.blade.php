@props(['value' => null, 'count' => 0])
@if ($value && $count)
    <span {{ $attributes->class(['inline-flex items-center gap-1 text-sm']) }} aria-label="Rating {{ number_format($value, 1, ',', '') }} dari 5 dari {{ $count }} ulasan">
        <span class="text-brand-ink" aria-hidden="true">★</span><b>{{ number_format($value, 1, ',', '') }}</b><span class="text-muted">({{ $count }})</span>
    </span>
@else
    <span {{ $attributes->class(['badge badge-brand']) }}>Baru</span>
@endif
