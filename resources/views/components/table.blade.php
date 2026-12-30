<div {{ $attributes->class(['panel', 'overflow-x-auto'])->merge(['data-reveal' => '']) }}>
    <table class="data-table">{{ $slot }}</table>
</div>
