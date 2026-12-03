<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center px-5 py-2.5 bg-rose-700 border border-transparent rounded-lg font-medium text-sm text-white hover:bg-rose-800 active:bg-rose-900 focus:outline-none focus:ring-2 focus:ring-rose-400 focus:ring-offset-2 transition-colors duration-200 ease-in-out']) }}>
    {{ $slot }}
</button>
