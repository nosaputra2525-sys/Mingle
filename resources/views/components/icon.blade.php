@props(['name', 'class' => ''])
<i {{ $attributes->class(['ph', 'ph-'.$name, 'inline-block align-middle', $class])->merge(['aria-hidden' => 'true', 'data-phosphor' => $name]) }}></i>
