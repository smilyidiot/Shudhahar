@props(['photos'])

<div x-data="{ lightboxOpen: false, lightboxSrc: null, lightboxAlt: '' }" @keydown.escape.window="lightboxOpen = false">
    @if ($photos->isEmpty())
        <p class="text-sm text-stone-400 italic">{{ __('No photos uploaded yet.') }}</p>
    @else
        <div class="flex flex-wrap gap-3">
            @foreach ($photos as $photo)
                <button type="button"
                        @click="lightboxOpen = true; lightboxSrc = '{{ route('document-photos.show', $photo) }}'; lightboxAlt = '{{ $photo->caption ?? '' }}'"
                        class="block text-left w-24">
                    <img src="{{ route('document-photos.show', $photo) }}" alt="{{ $photo->caption ?? '' }}"
                         class="w-24 h-24 object-cover rounded-lg ring-1 ring-stone-900/5 hover:ring-accent-400 transition-shadow duration-150">
                    @if ($photo->caption)
                        <p class="text-xs text-stone-600 mt-1 truncate">{{ $photo->caption }}</p>
                    @endif
                    <p class="text-[11px] text-stone-400">{{ $photo->taken_at->format('d M Y, g:i A') }}</p>
                </button>
            @endforeach
        </div>

        <div x-show="lightboxOpen"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-8"
             x-transition:enter="ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
             x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
             style="display: none;">
            <div class="absolute inset-0 bg-stone-900/80" @click="lightboxOpen = false"></div>
            <button type="button" @click="lightboxOpen = false"
                    class="absolute top-5 right-5 p-2 rounded-full bg-white/10 text-white hover:bg-white/20 transition-colors duration-150">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
            <img :src="lightboxSrc" :alt="lightboxAlt" class="relative max-w-full max-h-full rounded-xl shadow-2xl" @click.stop>
        </div>
    @endif
</div>
