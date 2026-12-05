<div class="max-w-3xl space-y-6">
    <div class="flex items-center justify-between gap-3">
        <div>
            <h2 class="font-serif text-2xl font-semibold text-stone-900">{{ __('Daily Hygiene Log') }}</h2>
            <p class="text-sm text-stone-500 mt-1">{{ __('Log each checklist item with a photo once it\'s done today. Photos must be the original camera shot — location and timestamp are checked automatically.') }}</p>
        </div>
        <a href="{{ route('dashboard') }}" wire:navigate class="shrink-0 text-sm font-medium text-accent-700 hover:text-accent-900 transition-colors duration-150">
            &larr; {{ __('Back to Dashboard') }}
        </a>
    </div>

    <div class="space-y-4">
        @foreach ($activityTypes as $type)
            @php
                $todayLog = $this->todayLogs[$type->value] ?? null;
                $lastLog = $this->lastPerformed[$type->value] ?? null;
            @endphp
            <div class="bg-white shadow-card ring-1 ring-stone-900/5 rounded-2xl p-6">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 class="font-medium text-stone-900">{{ $type->label() }}</h3>
                        @if ($todayLog)
                            <p class="text-xs text-emerald-700 mt-1">{{ __('Done today at') }} {{ $todayLog->performed_at->format('g:i A') }}</p>
                        @elseif ($lastLog)
                            <p class="text-xs text-stone-500 mt-1">{{ __('Last performed') }}: {{ $lastLog->performed_at->diffForHumans() }}</p>
                        @else
                            <p class="text-xs text-stone-400 mt-1">{{ __('Never logged yet') }}</p>
                        @endif
                    </div>
                    <span @class([
                        'shrink-0 inline-block px-2.5 py-1 text-xs font-medium rounded-full',
                        'bg-emerald-50 text-emerald-700' => $todayLog,
                        'bg-amber-50 text-amber-700' => ! $todayLog,
                    ])>
                        {{ $todayLog ? __('Done today') : __('Pending today') }}
                    </span>
                </div>

                @if ($todayLog && $todayLog->photos->isNotEmpty())
                    <div class="flex flex-wrap gap-2 mt-4">
                        @foreach ($todayLog->photos as $photo)
                            <img src="{{ route('hygiene-photos.show', $photo) }}" alt="{{ $type->label() }}"
                                 class="w-16 h-16 object-cover rounded-lg ring-1 ring-stone-900/5">
                        @endforeach
                    </div>
                @endif

                <div class="mt-4 pt-4 border-t border-stone-100 flex flex-col gap-3">
                    <input type="file" wire:model="uploads.{{ $type->value }}" multiple accept="image/*"
                           class="min-w-0 max-w-full text-sm text-stone-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-medium file:bg-stone-100 file:text-stone-700 hover:file:bg-stone-200 file:transition-colors">
                    @foreach ($errors->keys() as $errorKey)
                        @continue(! str_starts_with($errorKey, "uploads.{$type->value}"))
                        <p class="text-sm text-rose-700">{{ $errors->first($errorKey) }}</p>
                    @endforeach

                    <input type="text" wire:model="notes.{{ $type->value }}" placeholder="{{ __('Notes (optional)') }}"
                           class="border-stone-300 bg-stone-50/50 focus:bg-white focus:border-accent-400 focus:ring-accent-400 rounded-lg shadow-sm text-sm w-full transition-colors duration-200">

                    <x-secondary-button wire:click="logActivity('{{ $type->value }}')" wire:loading.attr="disabled" class="self-start">
                        {{ $todayLog ? __('Add More Photos') : __('Mark Done Today') }}
                    </x-secondary-button>
                </div>
            </div>
        @endforeach
    </div>
</div>
