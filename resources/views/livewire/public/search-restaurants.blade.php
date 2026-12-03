<div class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 xl:px-12 py-10">
    <div class="mb-8">
        <h1 class="font-serif text-3xl font-semibold text-stone-900">{{ __('Verified Restaurants') }}</h1>
        <p class="mt-2 text-stone-500">{{ __('Every restaurant here has had its compliance documents reviewed and approved by an inspection officer.') }}</p>
    </div>

    <div class="flex flex-col sm:flex-row gap-3 mb-8">
        <input type="text" wire:model.live.debounce.400ms="search" placeholder="{{ __('Search by name...') }}"
               class="border-stone-300 bg-stone-50/50 focus:bg-white focus:border-accent-400 focus:ring-accent-400 rounded-lg shadow-sm flex-1 transition-colors duration-200">

        <select wire:model.live="category" class="border-stone-300 bg-stone-50/50 focus:bg-white focus:border-accent-400 focus:ring-accent-400 rounded-lg shadow-sm sm:w-56 transition-colors duration-200">
            <option value="">{{ __('All categories') }}</option>
            @foreach ($categories as $option)
                <option value="{{ $option }}">{{ $option }}</option>
            @endforeach
        </select>
    </div>

    @if ($restaurants->isEmpty())
        <div class="bg-white shadow-card ring-1 ring-stone-900/5 rounded-2xl p-10 text-center text-stone-500">
            {{ __('No verified restaurants match your search yet.') }}
        </div>
    @else
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 2xl:grid-cols-5 gap-5">
            @foreach ($restaurants as $restaurant)
                <a href="{{ route('restaurants.show', $restaurant) }}" wire:navigate
                   class="block bg-white shadow-card ring-1 ring-stone-900/5 rounded-2xl overflow-hidden hover:-translate-y-0.5 hover:shadow-lg transition-all duration-200">
                    <x-restaurant-cover :category="$restaurant->category" :image="$restaurant->cover_image_url" height="h-28" />
                    <div class="p-6">
                    <div class="flex items-start justify-between gap-2">
                        <h3 class="font-serif text-lg font-semibold text-stone-900">{{ $restaurant->name }}</h3>
                        <span class="shrink-0 inline-flex items-center gap-1 px-2 py-1 text-xs font-medium rounded-full bg-emerald-50 text-emerald-700">
                            {{ __('Verified') }}
                        </span>
                    </div>
                    <p class="text-sm text-stone-500 mt-1">{{ $restaurant->category }}</p>
                    <p class="text-sm text-stone-400 mt-1 truncate">{{ $restaurant->address }}</p>

                    @if ($restaurant->rating)
                        <div class="mt-3 flex items-center gap-1 text-accent-600">
                            @for ($i = 1; $i <= 5; $i++)
                                <svg class="w-4 h-4 {{ $i <= $restaurant->rating ? '' : 'text-stone-200' }}" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M10 1.5l2.7 5.6 6.1.9-4.4 4.3 1 6.1L10 15.4l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9L10 1.5z"/>
                                </svg>
                            @endfor
                        </div>
                    @endif
                    </div>
                </a>
            @endforeach
        </div>

        <div class="mt-8">
            {{ $restaurants->links() }}
        </div>
    @endif
</div>
