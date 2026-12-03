@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'border-stone-300 bg-stone-50/50 focus:bg-white focus:border-accent-400 focus:ring-accent-400 rounded-lg shadow-sm transition-colors duration-200']) }}>
