<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center px-5 py-2.5 bg-stone-900 border border-transparent rounded-lg font-medium text-sm text-white hover:bg-accent-600 focus:bg-accent-600 active:bg-stone-800 focus:outline-none focus:ring-2 focus:ring-accent-400 focus:ring-offset-2 transition-colors duration-200 ease-in-out']) }}>
    {{ $slot }}
</button>
