<button {{ $attributes->merge(['type' => 'button', 'class' => 'inline-flex items-center px-5 py-2.5 bg-white border border-stone-300 rounded-lg font-medium text-sm text-stone-700 hover:border-accent-400 hover:text-accent-700 focus:outline-none focus:ring-2 focus:ring-accent-400 focus:ring-offset-2 disabled:opacity-25 transition-colors duration-200 ease-in-out']) }}>
    {{ $slot }}
</button>
