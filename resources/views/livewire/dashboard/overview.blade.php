<div class="space-y-6">
    @if ($role === 'officer')
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <x-stat-card label="{{ __('Total Restaurants') }}" :value="$totalRestaurants"
                         clickable :active="$officerFilter === 'all'" wire:click="setOfficerFilter('all')" />
            <x-stat-card label="{{ __('Verified') }}" :value="$verifiedCount"
                         clickable :active="$officerFilter === 'approved'" wire:click="setOfficerFilter('approved')" />
            <x-stat-card label="{{ __('Unverified') }}" :value="$unverifiedCount"
                         clickable :active="$officerFilter === 'unverified'" wire:click="setOfficerFilter('unverified')" />
            <x-stat-card label="{{ __('Awaiting Review') }}" :value="$pendingReviewCount" accent
                         clickable :active="$officerFilter === 'pending'" wire:click="setOfficerFilter('pending')" />
        </div>

        <div class="bg-white shadow-card ring-1 ring-stone-900/5 rounded-2xl p-6">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                <h3 class="font-serif text-lg font-semibold text-stone-900">{{ __('Registered Restaurants') }}</h3>
                <div class="flex flex-wrap gap-2">
                    @foreach (['all' => __('All'), 'draft' => __('Draft'), 'pending' => __('Pending'), 'approved' => __('Approved')] as $value => $label)
                        <button type="button" wire:click="setOfficerFilter('{{ $value }}')"
                                @class([
                                    'px-3 py-1.5 text-xs font-medium rounded-full transition-colors duration-150',
                                    'bg-stone-900 text-white' => $officerFilter === $value,
                                    'bg-stone-100 text-stone-600 hover:bg-stone-200' => $officerFilter !== $value,
                                ])>
                            {{ $label }}
                        </button>
                    @endforeach
                </div>
            </div>

            @forelse ($allRestaurants as $restaurant)
                <a href="{{ route('officer.restaurants.review', $restaurant) }}" wire:navigate
                   class="flex items-center justify-between gap-3 border-t border-stone-100 -mx-2 px-2 py-3 first:border-t-0 first:pt-0 rounded-lg hover:bg-stone-50 transition-colors duration-150">
                    <div class="min-w-0">
                        <p class="font-medium text-stone-800 truncate">{{ $restaurant->name }}</p>
                        <p class="text-sm text-stone-500">{{ __('Owner') }}: {{ $restaurant->owner->name }}</p>
                    </div>
                    <span @class([
                        'shrink-0 px-2 py-1 text-xs font-medium rounded-full',
                        'bg-emerald-50 text-emerald-700' => $restaurant->status->value === 'verified',
                        'bg-stone-100 text-stone-600' => $restaurant->status->value !== 'verified',
                    ])>
                        {{ str($restaurant->status->value)->replace('_', ' ')->title() }}
                    </span>
                </a>
            @empty
                <p class="text-sm text-stone-500">{{ __('No restaurants match this filter.') }}</p>
            @endforelse
        </div>
    @elseif ($role === 'admin')
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <x-stat-card label="{{ __('Total Restaurants') }}" :value="$totalRestaurants" />
            <x-stat-card label="{{ __('Verified') }}" :value="$verifiedCount" />
            <x-stat-card label="{{ __('Unverified') }}" :value="$unverifiedCount" />
            <x-stat-card label="{{ __('Awaiting Review') }}" :value="$pendingReviewCount" accent />
        </div>

        <div class="bg-white shadow-card ring-1 ring-stone-900/5 rounded-2xl p-6">
            <h3 class="font-serif text-lg font-semibold text-stone-900 mb-4">{{ __('Users by Role') }}</h3>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                @foreach ($userCounts as $roleName => $count)
                    <div>
                        <p class="text-xs uppercase tracking-wide text-stone-500">{{ ucfirst($roleName) }}</p>
                        <p class="text-xl font-semibold text-stone-900">{{ $count }}</p>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="flex flex-wrap gap-3">
            <a href="{{ route('restaurants.directory') }}" wire:navigate>
                <x-primary-button>{{ __('Browse All Restaurants') }}</x-primary-button>
            </a>
        </div>

        <div class="bg-white shadow-card ring-1 ring-stone-900/5 rounded-2xl p-6">
            <h3 class="font-serif text-lg font-semibold text-stone-900 mb-4">{{ __('Recently Registered') }}</h3>
            @forelse ($recentRestaurants as $restaurant)
                <div class="flex items-center justify-between border-t border-stone-100 py-3 first:border-t-0 first:pt-0">
                    <div>
                        <p class="font-medium text-stone-800">{{ $restaurant->name }}</p>
                        <p class="text-sm text-stone-500">{{ __('Owner') }}: {{ $restaurant->owner->name }}</p>
                    </div>
                    <span @class([
                        'px-2 py-1 text-xs font-medium rounded-full',
                        'bg-emerald-50 text-emerald-700' => $restaurant->status->value === 'verified',
                        'bg-stone-100 text-stone-600' => $restaurant->status->value !== 'verified',
                    ])>
                        {{ str($restaurant->status->value)->replace('_', ' ')->title() }}
                    </span>
                </div>
            @empty
                <p class="text-sm text-stone-500">{{ __('No restaurants registered yet.') }}</p>
            @endforelse
        </div>
    @else {{-- public role --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <x-stat-card label="{{ __('Total Restaurants') }}" :value="$totalRestaurants" />
            <x-stat-card label="{{ __('Verified') }}" :value="$verifiedCount" accent />
            <x-stat-card label="{{ __('Unverified') }}" :value="$unverifiedCount" />
        </div>

        <div class="flex flex-wrap gap-3">
            <a href="{{ route('restaurants.directory') }}" wire:navigate>
                <x-primary-button>{{ __('Browse All Restaurants') }}</x-primary-button>
            </a>
        </div>

        <div class="bg-white shadow-card ring-1 ring-stone-900/5 rounded-2xl p-6">
            <h3 class="font-serif text-lg font-semibold text-stone-900 mb-4">{{ __('Recently Registered') }}</h3>
            @forelse ($recentRestaurants as $restaurant)
                <div class="flex items-center justify-between border-t border-stone-100 py-3 first:border-t-0 first:pt-0">
                    <div>
                        <p class="font-medium text-stone-800">{{ $restaurant->name }}</p>
                        <p class="text-sm text-stone-500">{{ $restaurant->category }}</p>
                    </div>
                    <span @class([
                        'px-2 py-1 text-xs font-medium rounded-full',
                        'bg-emerald-50 text-emerald-700' => $restaurant->status->value === 'verified',
                        'bg-stone-100 text-stone-600' => $restaurant->status->value !== 'verified',
                    ])>
                        {{ str($restaurant->status->value)->replace('_', ' ')->title() }}
                    </span>
                </div>
            @empty
                <p class="text-sm text-stone-500">{{ __('No restaurants registered yet.') }}</p>
            @endforelse
        </div>
    @endif
</div>
