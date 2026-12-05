<div @class(['px-4 sm:px-6 lg:px-8 py-10' => $embedded, 'max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-10' => ! $embedded])
     x-data="{ lightboxOpen: false, lightboxSrc: null, lightboxAlt: '' }"
     @keydown.escape.window="lightboxOpen = false">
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

    @php
        $statusPillClasses = fn (string $status) => [
            'shrink-0 inline-block px-2.5 py-1 text-xs font-medium rounded-full',
            'bg-emerald-50 text-emerald-700' => $status === 'approved',
            'bg-amber-50 text-amber-700' => $status === 'pending',
            'bg-rose-50 text-rose-700' => $status === 'rejected',
            'bg-stone-100 text-stone-500' => $status === 'not_submitted',
        ];
        $statusLabel = fn (string $status) => match ($status) {
            'approved' => __('Approved'),
            'pending' => __('Pending'),
            'rejected' => __('Rejected'),
            default => __('Not submitted'),
        };
        $validityPillClasses = fn (string $validity) => [
            'ms-1.5 inline-block px-2.5 py-1 text-xs font-medium rounded-full',
            'bg-emerald-50 text-emerald-700' => $validity === 'valid',
            'bg-amber-50 text-amber-700' => $validity === 'expiring_soon',
            'bg-rose-50 text-rose-700' => $validity === 'expired',
        ];
    @endphp

    {{-- Category checklist + daily hygiene activities: one shared two-panel
         layout used everywhere this component is rendered (standalone page,
         officer/owner "Preview Public Profile" panel, directory guest-preview
         drawer). Which half of the layout shows is decided by the wrapper's
         own rendered width (via ResizeObserver, since Tailwind v3 has no
         built-in container queries and we don't need a new plugin just for
         this), so the same markup naturally collapses to the mobile category
         selector when it's rendered inside a narrow fixed-width drawer, and
         expands to the full two-panel grid wherever it has the room — rather
         than two separate, drifting code paths keyed off $embedded. --}}
    <div class="mt-6"
         x-data="{ wide: false }"
         x-init="wide = $el.offsetWidth >= 768; new ResizeObserver(([e]) => wide = e.contentRect.width >= 768).observe($el)">
        {{-- Compact category selector — shown whenever the container is too
             narrow for the two-panel grid below. --}}
        <div class="mb-4" x-show="! wide">
            <label for="category-select" class="sr-only">{{ __('Compliance category') }}</label>
            <select id="category-select" wire:model.live="activeCategoryValue"
                    class="border-stone-300 bg-white focus:border-accent-400 focus:ring-accent-400 rounded-lg shadow-sm w-full text-sm transition-colors duration-200">
                @foreach ($categories as $docCategory)
                    @php
                        $status = $this->categoryStatuses[$docCategory->value];
                    @endphp
                    <option value="{{ $docCategory->value }}">{{ $docCategory->label() }} — {{ $statusLabel($status['status']) }}</option>
                @endforeach
            </select>
        </div>

        <div class="grid gap-6 items-start" :class="{ 'grid-cols-[280px_minmax(0,1fr)]': wide }">
            {{-- Left panel: category navigation --}}
            <div class="bg-white shadow-card ring-1 ring-stone-900/5 rounded-2xl p-3 max-h-[calc(100vh-3rem)] overflow-y-auto"
                 x-show="wide" :class="{ 'sticky top-6': wide }">
                <nav class="space-y-1">
                    @foreach ($categories as $docCategory)
                        @php
                            $status = $this->categoryStatuses[$docCategory->value];
                        @endphp
                        <button type="button" wire:click="selectCategory('{{ $docCategory->value }}')"
                                @class([
                                    'w-full flex items-center justify-between gap-2 px-3 py-2.5 rounded-lg text-left transition-colors duration-150',
                                    'bg-accent-50 ring-1 ring-accent-200' => $activeCategoryValue === $docCategory->value,
                                    'hover:bg-stone-50' => $activeCategoryValue !== $docCategory->value,
                                ])>
                            <span @class([
                                'text-sm font-medium',
                                'text-accent-900' => $activeCategoryValue === $docCategory->value,
                                'text-stone-700' => $activeCategoryValue !== $docCategory->value,
                            ])>{{ $docCategory->label() }}</span>
                            <span @class($statusPillClasses($status['status']))>{{ $statusLabel($status['status']) }}</span>
                        </button>
                    @endforeach
                </nav>
            </div>

            {{-- Right panel: selected category's details --}}
            <div class="bg-white shadow-card ring-1 ring-stone-900/5 rounded-2xl p-6 sm:p-8">
                @php
                    $active = $this->categoryStatuses[$activeCategoryValue];
                    $guidance = $this->activeCategory->guidance();
                    $activities = $this->activeCategoryActivities;
                    $photos = $this->activeCategoryPhotos;
                @endphp

                <div class="flex flex-wrap items-center gap-2 mb-1">
                    <h2 class="font-serif text-xl font-semibold text-stone-900">{{ $this->activeCategory->label() }}</h2>
                    <span @class($statusPillClasses($active['status']))>{{ $statusLabel($active['status']) }}</span>
                    @if ($active['expiry_status'])
                        <span @class($validityPillClasses($active['expiry_status']))>
                            @if ($active['expiry_status'] === 'expired')
                                {{ __('Expired') }} {{ $active['expiry_date']->format('d M Y') }}
                            @elseif ($active['expiry_status'] === 'expiring_soon')
                                {{ __('Expiring soon') }} ({{ $active['expiry_date']->format('d M Y') }})
                            @else
                                {{ __('Valid until') }} {{ $active['expiry_date']->format('d M Y') }}
                            @endif
                        </span>
                    @endif
                </div>
                <p class="text-sm text-stone-600 mt-3">{{ $guidance['why'] }}</p>

                @if ($active['status'] === 'rejected' && $active['notes'])
                    <div class="mt-4 px-4 py-3 rounded-lg bg-rose-50 text-sm text-rose-700">
                        <span class="font-medium">{{ __('Officer remarks') }}:</span> {{ $active['notes'] }}
                    </div>
                @endif

                @if (empty($activities) && $photos->isEmpty() && $active['status'] === 'not_submitted')
                    <div class="mt-8 py-10 text-center">
                        <svg class="w-10 h-10 text-stone-300 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        <p class="text-sm text-stone-400">{{ __('No evidence recorded yet for this category.') }}</p>
                    </div>
                @endif

                @if ($photos->isNotEmpty())
                    <div class="mt-6 pt-6 border-t border-stone-100">
                        <h3 class="text-xs font-semibold uppercase tracking-wide text-stone-500 mb-3">{{ __('Uploaded Evidence') }}</h3>
                        <x-document-photo-gallery :photos="$photos" />
                        <p class="text-xs text-stone-400 mt-2">{{ __('Timestamps and coordinates for each photo are read from the camera file itself and verified at upload.') }}</p>
                    </div>
                @endif

                @if (! empty($activities))
                    <div class="mt-6 pt-6 border-t border-stone-100 space-y-6">
                        <h3 class="text-xs font-semibold uppercase tracking-wide text-stone-500">{{ __('Daily Activities') }}</h3>

                        @foreach ($activities as $item)
                            <div class="border-t border-stone-100 pt-5 first:border-t-0 first:pt-0">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <p class="text-sm font-medium text-stone-800">{{ $item['type']->label() }}</p>
                                        @if ($item['log'])
                                            <p class="text-xs text-stone-500 mt-0.5">
                                                {{ __('Last performed') }}: {{ $item['log']->performed_at->format('d M Y, g:i A') }}
                                                ({{ $item['log']->performed_at->diffForHumans() }})
                                            </p>
                                        @else
                                            <p class="text-xs text-stone-400 mt-0.5">{{ __('Not logged yet') }}</p>
                                        @endif
                                    </div>
                                    <span @class([
                                        'shrink-0 inline-block px-2.5 py-1 text-xs font-medium rounded-full',
                                        'bg-emerald-50 text-emerald-700' => $item['doneToday'],
                                        'bg-stone-100 text-stone-500' => ! $item['doneToday'],
                                    ])>
                                        {{ $item['doneToday'] ? __('Done today') : __('Pending today') }}
                                    </span>
                                </div>

                                @if ($item['log'] && $item['log']->notes)
                                    <p class="text-sm text-stone-600 mt-2">{{ $item['log']->notes }}</p>
                                @endif

                                @if ($item['log'] && $item['log']->photos->isNotEmpty())
                                    <div class="flex flex-wrap gap-3 mt-3">
                                        @foreach ($item['log']->photos as $photo)
                                            <button type="button"
                                                    @click="lightboxOpen = true; lightboxSrc = '{{ route('hygiene-photos.show', $photo) }}'; lightboxAlt = '{{ $item['type']->label() }}'"
                                                    class="block">
                                                <img src="{{ route('hygiene-photos.show', $photo) }}" alt="{{ $item['type']->label() }}"
                                                     class="w-20 h-20 object-cover rounded-lg ring-1 ring-stone-900/5 hover:ring-accent-400 transition-shadow duration-150">
                                            </button>
                                        @endforeach
                                    </div>
                                    <p class="text-xs text-stone-400 mt-2">{{ __('Timestamps and coordinates for each photo are read from the camera file itself and verified at upload.') }}</p>
                                @elseif ($item['log'])
                                    <p class="text-xs text-stone-400 italic mt-2">{{ __('No photos on this entry.') }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Lightbox overlay --}}
    <div x-show="lightboxOpen"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-8"
         x-transition:enter="ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
         x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0">
        <div class="absolute inset-0 bg-stone-900/80" @click="lightboxOpen = false"></div>
        <button type="button" @click="lightboxOpen = false"
                class="absolute top-5 right-5 p-2 rounded-full bg-white/10 text-white hover:bg-white/20 transition-colors duration-150">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
        <img :src="lightboxSrc" :alt="lightboxAlt" class="relative max-w-full max-h-full rounded-xl shadow-2xl" @click.stop>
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
