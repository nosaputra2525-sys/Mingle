@props(['action', 'button', 'variant' => 'danger', 'name' => 'reason', 'placeholder' => 'Tulis alasan yang jelas', 'fields' => []])
<details class="w-full">
    <summary class="btn btn-{{ $variant }} inline-flex cursor-pointer list-none">{{ $button }}</summary>
    <form method="POST" action="{{ $action }}" class="mt-2 w-full max-w-sm" novalidate>
        @csrf
        @foreach ($fields as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
        <textarea name="{{ $name }}" class="field" maxlength="1000" placeholder="{{ $placeholder }}" aria-label="{{ $button }}"></textarea>
        <x-button type="submit" :variant="$variant" class="mt-2 w-full">{{ $button }}</x-button>
    </form>
</details>
