@props(['icon' => null, 'tone' => 1, 'class' => ''])
@php($iconName = ['book' => 'book-open-text', 'box' => 'package'][$icon] ?? $icon)
<span {{ $attributes->merge(['class' => 'cover inline-flex items-center justify-center '.$class]) }} data-tone="{{ $tone }}" aria-hidden="true"><x-icon :name="$iconName" class="h-8 w-8" /></span>
