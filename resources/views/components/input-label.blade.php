@props(['value'])

<label {{ $attributes->merge(['class' => 'block font-medium text-xs uppercase tracking-wide text-stone-500']) }}>
    {{ $value ?? $slot }}
</label>
