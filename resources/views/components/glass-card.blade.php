@props(['strong' => false, 'pad' => true])
<div {{ $attributes->class(['glass', 'glass-strong' => $strong, 'p-5' => $pad])->merge(['data-reveal' => '']) }}>{{ $slot }}</div>
