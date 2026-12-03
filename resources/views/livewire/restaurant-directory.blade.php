<div x-data="{ open: @entangle('selectedRestaurantId') }" class="py-10">
    <div class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 xl:px-12">
        <div class="mb-6">
            <h1 class="font-serif text-2xl font-semibold text-stone-900">{{ __('Restaurant Directory') }}</h1>
            <p class="mt-1 text-sm text-stone-500">{{ __('Every restaurant registered on ShudhAhar, at every stage of review.') }}</p>
        </div>

        <!-- Tabs -->
        <div class="flex gap-1 mb-6 border-b border-stone-200">
            @foreach (['all' => __('All Restaurants'), 'verified' => __('Verified'), 'unverified' => __('Unverified')] as $value => $label)
                <button wire:click="$set('tab', '{{ $value }}')"
                        @class([
                            'px-4 py-2.5 text-sm font-medium border-b-2 -mb-px transition-colors duration-150',
                            'border-accent-500 text-stone-900' => $tab === $value,
                            'border-transparent text-stone-500 hover:text-stone-800' => $tab !== $value,
                        ])>
                    {{ $label }}
                </button>
            @endforeach
        </div>

        <!-- Filters -->
        <div class="flex flex-col sm:flex-row gap-3 mb-6">
            <input type="text" wire:model.live.debounce.400ms="search" placeholder="{{ __('Search by name...') }}"
                   class="border-stone-300 bg-stone-50/50 focus:bg-white focus:border-accent-400 focus:ring-accent-400 rounded-lg shadow-sm flex-1 transition-colors duration-200">

            <select wire:model.live="category" class="border-stone-300 bg-stone-50/50 focus:bg-white focus:border-accent-400 focus:ring-accent-400 rounded-lg shadow-sm sm:w-56 transition-colors duration-200">
                <option value="">{{ __('All categories') }}</option>
                @foreach ($categories as $option)
                    <option value="{{ $option }}">{{ $option }}</option>
                @endforeach
            </select>
        </div>

        <!-- Listing -->
        @if ($restaurants->isEmpty())
            <div class="bg-white shadow-card ring-1 ring-stone-900/5 rounded-2xl p-10 text-center text-stone-500">
                {{ __('No restaurants match this view yet.') }}
            </div>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 2xl:grid-cols-5 gap-5">
                @foreach ($restaurants as $restaurant)
                    <button wire:click="selectRestaurant({{ $restaurant->id }})" type="button"
                            class="text-left bg-white shadow-card ring-1 ring-stone-900/5 rounded-2xl overflow-hidden hover:-translate-y-0.5 hover:shadow-lg transition-all duration-200">
                        <x-restaurant-cover :category="$restaurant->category" :image="$restaurant->cover_image_url" height="h-28" />
                        <div class="p-6">
                        <div class="flex items-start justify-between gap-2">
                            <h3 class="font-serif text-lg font-semibold text-stone-900">{{ $restaurant->name }}</h3>
                            @if ($restaurant->status->value === 'verified')
                                <span class="shrink-0 inline-flex items-center px-2 py-1 text-xs font-medium rounded-full bg-emerald-50 text-emerald-700">{{ __('Verified') }}</span>
                            @else
                                <span class="shrink-0 inline-flex items-center px-2 py-1 text-xs font-medium rounded-full bg-stone-100 text-stone-600">
                                    {{ str($restaurant->status->value)->replace('_', ' ')->title() }}
                                </span>
                            @endif
                        </div>
                        <p class="text-sm text-stone-500 mt-1">{{ $restaurant->category }}</p>
                        <p class="text-sm text-stone-400 mt-1 truncate">{{ $restaurant->address }}</p>
                        <p class="text-xs text-stone-400 mt-2">{{ __('FSSAI') }}: {{ $restaurant->fssai_license_no }}</p>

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
                    </button>
                @endforeach
            </div>

            <div class="mt-8">
                {{ $restaurants->links() }}
            </div>
        @endif
    </div>

    <!-- Backdrop -->
    <div x-show="open" x-transition.opacity.duration.200ms @click="$wire.closeDrawer()"
         class="fixed inset-0 bg-stone-900/40 z-40" style="display: none;"></div>

    <!-- Drawer: bottom-sheet on mobile, right-side panel on desktop -->
    <div x-show="open"
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="translate-y-full sm:translate-y-0 sm:translate-x-full"
         x-transition:enter-end="translate-y-0 sm:translate-x-0"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="translate-y-0 sm:translate-x-0"
         x-transition:leave-end="translate-y-full sm:translate-y-0 sm:translate-x-full"
         class="fixed inset-x-0 bottom-0 sm:inset-y-0 sm:right-0 sm:left-auto sm:w-[520px] max-h-[88vh] sm:max-h-none bg-stone-50 z-50 overflow-y-auto rounded-t-2xl sm:rounded-none shadow-card"
         style="display: none;">
        <div class="sticky top-0 bg-stone-50/95 backdrop-blur-sm border-b border-stone-200 px-6 py-4 flex items-center justify-between z-10">
            <span class="text-sm font-medium text-stone-500">{{ __('Restaurant Details') }}</span>
            <button @click="$wire.closeDrawer()" class="p-1.5 rounded-lg text-stone-400 hover:text-stone-700 hover:bg-stone-200 transition-colors duration-150">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <div class="p-6">
            @if ($this->selectedRestaurant)
                @if (auth()->user()->hasRole('officer'))
                    @livewire('officer.review-restaurant', ['restaurant' => $this->selectedRestaurant, 'embedded' => true], key('directory-review-'.$this->selectedRestaurantId))
                @else
                    @php
                        $isOwnRestaurant = $this->selectedRestaurant->owner_id === auth()->id();
                        $canPreview = $this->selectedRestaurant->status->value === 'verified' || $isOwnRestaurant;
                    @endphp

                    @if ($isOwnRestaurant)
                        <div class="mb-4 flex items-center justify-between gap-2 px-4 py-3 rounded-lg bg-stone-100 text-stone-700 text-sm">
                            {{ __('This is your restaurant.') }}
                            <a href="{{ route('restaurant.register') }}" wire:navigate class="font-medium text-accent-700 hover:text-accent-900 underline shrink-0">
                                {{ __('Manage it') }}
                            </a>
                        </div>
                    @endif

                    @if ($canPreview)
                        @livewire('public.restaurant-profile', ['restaurant' => $this->selectedRestaurant, 'embedded' => true], key('directory-preview-'.$this->selectedRestaurantId))
                    @else
                        <div class="bg-white shadow-card ring-1 ring-stone-900/5 rounded-2xl p-8 text-center text-stone-500 text-sm">
                            {{ __('Detailed profile information is available once this restaurant has been verified.') }}
                        </div>
                    @endif
                @endif
            @endif
        </div>
    </div>
</div>
