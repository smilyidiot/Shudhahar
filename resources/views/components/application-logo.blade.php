@props(['size' => 'text-2xl'])

<span {{ $attributes->merge(['class' => "font-serif font-semibold tracking-tight $size"]) }}>
    Shudh<span class="text-accent-500">Ahar</span>
</span>
