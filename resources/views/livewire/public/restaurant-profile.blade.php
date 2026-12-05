<div @class(['max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-10' => ! $embedded])>
    @unless ($restaurant->status->value === 'verified')
        <div class="mb-6 flex items-center gap-2 px-4 py-3 rounded-lg bg-accent-50 text-accent-800 text-sm">
            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.878 9.878L3 3m6.878 6.878L21 21" />
            </svg>
            {{ __('Preview mode — this is how the public will see this restaurant once verified. Not visible to the public yet.') }}
        </div>
    @endunless

    @unless ($embedded)
        <a href="{{ route('restaurants.index') }}" wire:navigate class="text-sm text-stone-500 hover:text-accent-700 transition-colors duration-150">
            &larr; {{ __('Back to all restaurants') }}
        </a>
    @endunless

    <div @class(['bg-white shadow-card ring-1 ring-stone-900/5 rounded-2xl overflow-hidden', 'mt-4' => ! $embedded])>
        <x-restaurant-cover :category="$restaurant->category" :image="$restaurant->cover_image_url" height="h-32" />
        <div class="p-8">
        <div class="flex items-start justify-between gap-3">
            <div>
                <h1 class="font-serif text-2xl font-semibold text-stone-900">{{ $restaurant->name }}</h1>
                <p class="text-sm text-stone-500 mt-1">{{ $restaurant->category }}</p>
            </div>
            @if ($restaurant->status->value === 'verified')
                <span class="shrink-0 inline-flex items-center gap-1 px-3 py-1 text-xs font-medium rounded-full bg-emerald-50 text-emerald-700">
                    {{ __('Verified') }}
                </span>
            @else
                <span class="shrink-0 inline-flex items-center gap-1 px-3 py-1 text-xs font-medium rounded-full bg-stone-100 text-stone-600">
                    {{ str($restaurant->status->value)->replace('_', ' ')->title() }}
                </span>
            @endif
        </div>

        @if ($restaurant->description)
            <p class="text-sm text-stone-600 mt-3">{{ $restaurant->description }}</p>
        @endif

        <p class="text-sm text-stone-600 mt-4">{{ $restaurant->address }}</p>

        @if ($restaurant->phone)
            <p class="text-sm text-stone-500 mt-1">{{ __('Phone') }}: {{ $restaurant->phone }}</p>
        @endif

        @if ($restaurant->rating)
            <div class="mt-3 flex items-center gap-1 text-accent-600">
                @for ($i = 1; $i <= 5; $i++)
                    <svg class="w-5 h-5 {{ $i <= $restaurant->rating ? '' : 'text-stone-200' }}" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M10 1.5l2.7 5.6 6.1.9-4.4 4.3 1 6.1L10 15.4l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9L10 1.5z"/>
                    </svg>
                @endfor
                <span class="ms-1 text-sm text-stone-500">({{ $restaurant->rating }}/5)</span>
            </div>
        @endif
        </div>
    </div>

    <div class="mt-6 bg-white shadow-card ring-1 ring-stone-900/5 rounded-2xl p-8">
        <h2 class="font-serif text-xl font-semibold text-stone-900 mb-5">{{ __('Compliance Checklist') }}</h2>
        <p class="text-sm text-stone-500 mb-5">{{ __('Verified compliance categories, as approved by an inspection officer.') }}</p>

        <div class="grid sm:grid-cols-2 gap-3">
            @foreach ($categories as $docCategory)
                @php($categoryStatus = $this->approvedCategories[$docCategory->value])
                <div class="flex items-center gap-2.5 p-3 rounded-lg bg-stone-50">
                    @if ($categoryStatus['approved'])
                        <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        <span class="text-sm text-stone-700">{{ $docCategory->label() }}</span>
                        @if ($categoryStatus['expiry_status'])
                            <span @class([
                                'ms-auto shrink-0 inline-block px-2 py-0.5 text-xs font-medium rounded-full',
                                'bg-emerald-50 text-emerald-700' => $categoryStatus['expiry_status'] === 'valid',
                                'bg-amber-50 text-amber-700' => $categoryStatus['expiry_status'] === 'expiring_soon',
                                'bg-rose-50 text-rose-700' => $categoryStatus['expiry_status'] === 'expired',
                            ])>
                                @if ($categoryStatus['expiry_status'] === 'expired')
                                    {{ __('Expired') }}
                                @elseif ($categoryStatus['expiry_status'] === 'expiring_soon')
                                    {{ __('Expiring soon') }}
                                @else
                                    {{ __('Valid') }}
                                @endif
                            </span>
                        @endif
                    @else
                        <svg class="w-5 h-5 text-stone-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                        <span class="text-sm text-stone-400">{{ $docCategory->label() }}</span>
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    @if ($this->qrCodeSvg)
        <div class="mt-6 bg-white shadow-card ring-1 ring-stone-900/5 rounded-2xl p-8">
            <h2 class="font-serif text-xl font-semibold text-stone-900 mb-1">{{ __('Share This Restaurant') }}</h2>
            <p class="text-sm text-stone-500 mb-5">{{ __('Scan or share this QR code — it opens this page directly, no account needed.') }}</p>

            <div class="flex items-center gap-5">
                <div class="shrink-0 p-2 bg-white ring-1 ring-stone-200 rounded-lg">
                    {!! $this->qrCodeSvg !!}
                </div>
                <a href="{{ route('restaurants.qr-code', $restaurant) }}"
                   class="inline-flex items-center gap-1.5 text-sm font-medium text-accent-700 hover:text-accent-900 transition-colors duration-150">
                    {{ __('Download QR Code') }}
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                    </svg>
                </a>
            </div>
        </div>
    @endif
</div>
