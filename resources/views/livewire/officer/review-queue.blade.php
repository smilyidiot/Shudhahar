<div class="max-w-3xl">
    <div class="bg-white overflow-hidden shadow-card ring-1 ring-stone-900/5 rounded-2xl">
        <div class="p-8 text-stone-900">
            <h3 class="font-serif text-xl font-semibold mb-5">{{ __('Restaurants pending review') }}</h3>

            @forelse ($restaurants as $restaurant)
                <div class="flex items-center justify-between border-t border-stone-100 py-4 first:border-t-0 first:pt-0">
                    <div>
                        <p class="font-medium text-stone-800">{{ $restaurant->name }}</p>
                        <p class="text-sm text-stone-500">{{ __('Owner') }}: {{ $restaurant->owner->name }}</p>
                    </div>
                    <a href="{{ route('officer.restaurants.review', $restaurant) }}" wire:navigate
                       class="text-sm font-medium text-accent-700 hover:text-accent-900 transition-colors duration-150">
                        {{ __('Review') }} &rarr;
                    </a>
                </div>
            @empty
                <p class="text-sm text-stone-500">{{ __('Nothing waiting for review right now.') }}</p>
            @endforelse
        </div>
    </div>
</div>
