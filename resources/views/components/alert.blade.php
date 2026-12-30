@if (session('status'))
    <div class="toast rounded-xl px-4 py-3 text-sm font-semibold badge-ok" role="status" data-toast="auto">
        <span class="flex-1">{{ session('status') }}</span>
        <button type="button" data-toast-close aria-label="Tutup pemberitahuan">×</button>
    </div>
@endif
@if ($errors->has('business'))
    <div class="toast rounded-xl px-4 py-3 text-sm font-semibold badge-bad" role="alert" data-toast="sticky">
        <span class="flex-1">{{ $errors->first('business') }}</span>
        <button type="button" data-toast-close aria-label="Tutup pemberitahuan">×</button>
    </div>
@endif
