@props(['label', 'value', 'accent' => false, 'clickable' => false, 'active' => false])

@php
    $classes = 'text-left w-full bg-white shadow-card rounded-2xl p-5 transition-all duration-150 '
        .($active ? 'ring-2 ring-accent-400' : 'ring-1 ring-stone-900/5')
        .($clickable ? ' hover:shadow-lg hover:-translate-y-0.5 cursor-pointer' : ' cursor-default');
@endphp

<button type="button" {{ $attributes->merge(['class' => $classes]) }}>
    <p class="text-xs font-medium uppercase tracking-wide text-stone-500">{{ $label }}</p>
    <p @class(['mt-1 font-serif text-3xl font-semibold', 'text-accent-600' => $accent, 'text-stone-900' => ! $accent])>
        {{ $value }}
    </p>
</button>
