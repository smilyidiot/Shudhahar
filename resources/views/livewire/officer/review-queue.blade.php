<div class="max-w-3xl">
    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
        <div class="p-6 text-gray-900">
            <h3 class="text-lg font-semibold mb-4">{{ __('Restaurants pending review') }}</h3>

            @forelse ($restaurants as $restaurant)
                <div class="flex items-center justify-between border-t py-3 first:border-t-0 first:pt-0">
                    <div>
                        <p class="font-medium">{{ $restaurant->name }}</p>
                        <p class="text-sm text-gray-500">{{ __('Owner') }}: {{ $restaurant->owner->name }}</p>
                    </div>
                    <a href="{{ route('officer.restaurants.review', $restaurant) }}" wire:navigate
                       class="text-sm text-indigo-600 hover:text-indigo-900 underline">
                        {{ __('Review') }}
                    </a>
                </div>
            @empty
                <p class="text-sm text-gray-500">{{ __('Nothing waiting for review right now.') }}</p>
            @endforelse
        </div>
    </div>
</div>
