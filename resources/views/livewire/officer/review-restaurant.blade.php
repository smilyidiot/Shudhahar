<div>
@if ($embedded)
    <div class="max-w-3xl space-y-6">
        <div class="bg-white overflow-hidden shadow-card ring-1 ring-stone-900/5 rounded-2xl">
            <div class="p-8 text-stone-900 space-y-2">
                <h3 class="font-serif text-xl font-semibold">{{ $restaurant->name }}</h3>
                <p class="text-sm text-stone-600">{{ $restaurant->address }}</p>
                <p class="text-sm text-stone-600">{{ __('FSSAI License') }}: {{ $restaurant->fssai_license_no }}</p>
                <p class="text-sm text-stone-600">{{ __('Owner') }}: {{ $restaurant->owner->name }}</p>
                <span class="inline-block px-2.5 py-1 text-xs font-medium rounded-full bg-stone-100 text-stone-700">
                    {{ __('Status') }}: {{ str($restaurant->status->value)->replace('_', ' ')->title() }}
                </span>

                <div class="pt-1">
                    <a href="{{ route('restaurants.show', $restaurant) }}" target="_blank" rel="noopener"
                       class="inline-flex items-center gap-1.5 text-sm font-medium text-accent-700 hover:text-accent-900 transition-colors duration-150">
                        {{ __('Preview Public Profile') }}
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                        </svg>
                    </a>
                </div>
            </div>
        </div>

        <div class="bg-white overflow-hidden shadow-card ring-1 ring-stone-900/5 rounded-2xl">
            <div class="p-8 text-stone-900 space-y-6">
                <h3 class="font-serif text-xl font-semibold">{{ __('Documents') }}</h3>

                @forelse ($restaurant->documents as $document)
                    @php
                        $isOpen = $activeCategoryValue === $document->category->value;
                        $fileExists = \Illuminate\Support\Facades\Storage::disk('local')->exists($document->file_path);
                        $fileExt = strtolower(pathinfo($document->file_path, PATHINFO_EXTENSION));
                    @endphp
                    <div class="border-t border-stone-100 pt-5 first:border-t-0 first:pt-0">
                        <button type="button"
                                wire:click="{{ $isOpen ? 'closePanel' : "openDocument('{$document->category->value}')" }}"
                                class="w-full flex items-center justify-between gap-3 text-left">
                            <span class="text-sm font-medium text-stone-800">{{ $document->category->label() }}</span>
                            <div class="flex items-center gap-2 shrink-0">
                                <span @class([
                                    'inline-block px-2.5 py-1 text-xs font-medium rounded-full',
                                    'bg-amber-50 text-amber-700' => $document->status->value === 'pending',
                                    'bg-emerald-50 text-emerald-700' => $document->status->value === 'approved',
                                    'bg-rose-50 text-rose-700' => $document->status->value === 'rejected',
                                ])>
                                    {{ ucfirst($document->status->value) }}
                                </span>
                                <svg @class(['w-4 h-4 text-stone-400 transition-transform duration-150', 'rotate-180' => $isOpen]) fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </div>
                        </button>

                        @if ($isOpen)
                            <div class="mt-3 space-y-3">
                                @if ($document->expiry_status)
                                    <span @class([
                                        'inline-block px-2.5 py-1 text-xs font-medium rounded-full',
                                        'bg-emerald-50 text-emerald-700' => $document->expiry_status === 'valid',
                                        'bg-amber-50 text-amber-700' => $document->expiry_status === 'expiring_soon',
                                        'bg-rose-50 text-rose-700' => $document->expiry_status === 'expired',
                                    ])>
                                        @if ($document->expiry_status === 'expired')
                                            {{ __('Expired') }} {{ $document->expiry_date->format('d M Y') }}
                                        @elseif ($document->expiry_status === 'expiring_soon')
                                            {{ __('Expiring') }} {{ $document->expiry_date->format('d M Y') }}
                                        @else
                                            {{ __('Valid until') }} {{ $document->expiry_date->format('d M Y') }}
                                        @endif
                                    </span>
                                @endif

                                @if ($fileExists)
                                    @if (in_array($fileExt, ['jpg', 'jpeg', 'png', 'webp', 'gif']))
                                        <img src="{{ route('documents.file', $document) }}" alt="{{ $document->category->label() }}" class="w-full rounded-lg ring-1 ring-stone-900/5">
                                    @elseif ($fileExt === 'pdf')
                                        {{-- Chrome's PDF viewer can render blank the first time an iframe
                                             appears inside this scrollable drawer. A tiny resize nudge forces
                                             it to repaint, but the plugin's own init time varies, so retry the
                                             nudge a few times rather than once. --}}
                                        <iframe src="{{ route('documents.file', $document) }}" class="w-full h-80 rounded-lg ring-1 ring-stone-900/5" title="{{ $document->category->label() }}"
                                                x-data x-init="$el.addEventListener('load', () => {
                                                    const nudge = () => {
                                                        const h = $el.offsetHeight;
                                                        $el.style.height = (h - 1) + 'px';
                                                        requestAnimationFrame(() => { $el.style.height = h + 'px' });
                                                    };
                                                    [300, 700, 1200, 2000].forEach(delay => setTimeout(nudge, delay));
                                                })"></iframe>
                                    @else
                                        <a href="{{ route('documents.file', $document) }}" target="_blank" rel="noopener"
                                           class="inline-flex items-center gap-1.5 text-sm font-medium text-accent-700 hover:text-accent-900 transition-colors duration-150">
                                            {{ __('Open file') }}
                                        </a>
                                    @endif
                                @else
                                    <p class="text-sm text-stone-400 italic">{{ __('No file on record for this demo document.') }}</p>
                                @endif

                                @if ($document->status->value === 'pending')
                                    <textarea wire:model="notes.{{ $document->category->value }}"
                                              class="border-stone-300 bg-stone-50/50 focus:bg-white focus:border-accent-400 focus:ring-accent-400 rounded-lg shadow-sm block w-full text-sm transition-colors duration-200"
                                              rows="2" placeholder="{{ __('Reason (required if rejecting)') }}"></textarea>
                                    <x-input-error :messages="$errors->get('notes.'.$document->category->value)" />

                                    <div class="flex gap-2">
                                        <x-primary-button wire:click="approve({{ $document->id }})">{{ __('Approve') }}</x-primary-button>
                                        <x-danger-button wire:click="reject({{ $document->id }})">{{ __('Reject') }}</x-danger-button>
                                    </div>
                                @elseif ($document->status->value === 'rejected' && $document->notes)
                                    <p class="text-sm text-rose-700">{{ __('Reason') }}: {{ $document->notes }}</p>
                                @endif
                            </div>
                        @endif
                    </div>
                @empty
                    <p class="text-sm text-stone-500">{{ __('No documents submitted yet.') }}</p>
                @endforelse
            </div>
        </div>

        @if ($restaurant->status->value !== 'verified')
            <div class="bg-white overflow-hidden shadow-card ring-1 ring-stone-900/5 rounded-2xl">
                <div class="p-8 text-stone-900 space-y-4">
                    <h3 class="font-serif text-xl font-semibold">{{ __('Finalize') }}</h3>
                    <p class="text-sm text-stone-500">{{ __('Assign a rating to mark this restaurant verified.') }}</p>

                    <div>
                        <x-input-label for="rating" :value="__('Rating (1-5)')" />
                        <select wire:model="rating" id="rating" class="border-stone-300 bg-stone-50/50 focus:bg-white focus:border-accent-400 focus:ring-accent-400 rounded-lg shadow-sm mt-1.5 transition-colors duration-200">
                            <option value="">{{ __('Select') }}</option>
                            @for ($i = 1; $i <= 5; $i++)
                                <option value="{{ $i }}">{{ $i }}</option>
                            @endfor
                        </select>
                        <x-input-error :messages="$errors->get('rating')" class="mt-2" />
                    </div>

                    <x-primary-button wire:click="markVerified">{{ __('Mark Verified') }}</x-primary-button>
                </div>
            </div>
        @endif
    </div>
@else
    <div class="py-10">
        <div class="px-4 sm:px-6 lg:px-8 xl:px-12">
            <div class="mb-6">
                <a href="{{ route('dashboard') }}" wire:navigate
                   class="inline-flex items-center gap-1.5 text-sm font-medium text-stone-600 hover:text-stone-900 transition-colors duration-150">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                    </svg>
                    {{ __('Back to Dashboard') }}
                </a>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-[420px_minmax(0,1fr)] gap-6 items-start">
                <!-- Left column -->
                <div class="space-y-6 min-w-0">
                    <div class="bg-white overflow-hidden shadow-card ring-1 ring-stone-900/5 rounded-2xl">
                        <div class="p-8 text-stone-900 space-y-2">
                            <h3 class="font-serif text-xl font-semibold">{{ $restaurant->name }}</h3>
                            <p class="text-sm text-stone-600">{{ $restaurant->address }}</p>
                            <p class="text-sm text-stone-600">{{ __('FSSAI License') }}: {{ $restaurant->fssai_license_no }}</p>
                            <p class="text-sm text-stone-600">{{ __('Owner') }}: {{ $restaurant->owner->name }}</p>
                            <span class="inline-block px-2.5 py-1 text-xs font-medium rounded-full bg-stone-100 text-stone-700">
                                {{ __('Status') }}: {{ str($restaurant->status->value)->replace('_', ' ')->title() }}
                            </span>

                            <div class="pt-1">
                                <button type="button" wire:click="openPreview"
                                        class="inline-flex items-center gap-1.5 text-sm font-medium text-accent-700 hover:text-accent-900 transition-colors duration-150">
                                    {{ __('Preview Public Profile') }}
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white overflow-hidden shadow-card ring-1 ring-stone-900/5 rounded-2xl">
                        <div class="p-8 text-stone-900">
                            <h3 class="font-serif text-xl font-semibold mb-2">{{ __('Documents') }}</h3>
                            <p class="text-sm text-stone-500 mb-4">{{ __('Click a document to see its requirements, view the file, or approve/reject it.') }}</p>

                            @forelse ($restaurant->documents as $document)
                                <button type="button" wire:click="openDocument('{{ $document->category->value }}')"
                                        @class([
                                            'w-full text-left border-t border-stone-100 px-3 -mx-3 py-4 first:border-t-0 rounded-lg transition-colors duration-150',
                                            'bg-accent-50/60' => $activeCategoryValue === $document->category->value,
                                            'hover:bg-stone-50' => $activeCategoryValue !== $document->category->value,
                                        ])>
                                    <div class="flex items-center justify-between gap-3">
                                        <span class="text-sm font-medium text-stone-800">{{ $document->category->label() }}</span>
                                        <span @class([
                                            'shrink-0 inline-block px-2.5 py-1 text-xs font-medium rounded-full',
                                            'bg-amber-50 text-amber-700' => $document->status->value === 'pending',
                                            'bg-emerald-50 text-emerald-700' => $document->status->value === 'approved',
                                            'bg-rose-50 text-rose-700' => $document->status->value === 'rejected',
                                        ])>
                                            {{ ucfirst($document->status->value) }}
                                        </span>
                                    </div>
                                </button>
                            @empty
                                <p class="text-sm text-stone-500">{{ __('No documents submitted yet.') }}</p>
                            @endforelse
                        </div>
                    </div>

                    @if ($restaurant->status->value !== 'verified')
                        <div class="bg-white overflow-hidden shadow-card ring-1 ring-stone-900/5 rounded-2xl">
                            <div class="p-8 text-stone-900 space-y-4">
                                <h3 class="font-serif text-xl font-semibold">{{ __('Finalize') }}</h3>
                                <p class="text-sm text-stone-500">{{ __('Assign a rating to mark this restaurant verified.') }}</p>

                                <div>
                                    <x-input-label for="rating" :value="__('Rating (1-5)')" />
                                    <select wire:model="rating" id="rating" class="border-stone-300 bg-stone-50/50 focus:bg-white focus:border-accent-400 focus:ring-accent-400 rounded-lg shadow-sm mt-1.5 transition-colors duration-200">
                                        <option value="">{{ __('Select') }}</option>
                                        @for ($i = 1; $i <= 5; $i++)
                                            <option value="{{ $i }}">{{ $i }}</option>
                                        @endfor
                                    </select>
                                    <x-input-error :messages="$errors->get('rating')" class="mt-2" />
                                </div>

                                <x-primary-button wire:click="markVerified">{{ __('Mark Verified') }}</x-primary-button>
                            </div>
                        </div>
                    @endif
                </div>

                <!-- Right column: detail panel -->
                <div class="lg:sticky lg:top-6">
                    @if ($panel === 'preview')
                        <div class="bg-white shadow-card ring-1 ring-stone-900/5 rounded-2xl overflow-hidden">
                            <div class="sticky top-0 bg-white/95 backdrop-blur-sm flex items-center justify-between px-6 py-4 border-b border-stone-100 z-10">
                                <span class="text-sm font-medium text-stone-500">{{ __('Public Profile Preview') }}</span>
                                <button type="button" wire:click="closePanel" class="p-1.5 rounded-lg text-stone-400 hover:text-stone-700 hover:bg-stone-100 transition-colors duration-150">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            </div>
                            <div class="max-h-[75vh] overflow-y-auto">
                                @livewire('public.restaurant-profile', ['restaurant' => $restaurant, 'embedded' => true], key('officer-preview-'.$restaurant->id))
                            </div>
                        </div>
                    @elseif ($panel === 'document' && $this->activeCategory)
                        @php
                            $guidance = $this->activeCategory->guidance();
                            $fileExists = $this->activeDocument && \Illuminate\Support\Facades\Storage::disk('local')->exists($this->activeDocument->file_path);
                            $fileExt = $this->activeDocument ? strtolower(pathinfo($this->activeDocument->file_path, PATHINFO_EXTENSION)) : null;
                        @endphp
                        <div class="bg-white shadow-card ring-1 ring-stone-900/5 rounded-2xl p-6 space-y-5 max-h-[85vh] overflow-y-auto">
                            <div class="flex items-start justify-between gap-3">
                                <h3 class="font-serif text-lg font-semibold text-stone-900">{{ $this->activeCategory->label() }}</h3>
                                <button type="button" wire:click="closePanel" class="p-1.5 rounded-lg text-stone-400 hover:text-stone-700 hover:bg-stone-100 transition-colors duration-150 shrink-0">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            </div>

                            <span @class([
                                'inline-block px-2.5 py-1 text-xs font-medium rounded-full',
                                'bg-amber-50 text-amber-700' => $this->activeDocument->status->value === 'pending',
                                'bg-emerald-50 text-emerald-700' => $this->activeDocument->status->value === 'approved',
                                'bg-rose-50 text-rose-700' => $this->activeDocument->status->value === 'rejected',
                            ])>
                                {{ ucfirst($this->activeDocument->status->value) }}
                            </span>
                            @if ($this->activeDocument->expiry_status)
                                <span @class([
                                    'ml-1.5 inline-block px-2.5 py-1 text-xs font-medium rounded-full',
                                    'bg-emerald-50 text-emerald-700' => $this->activeDocument->expiry_status === 'valid',
                                    'bg-amber-50 text-amber-700' => $this->activeDocument->expiry_status === 'expiring_soon',
                                    'bg-rose-50 text-rose-700' => $this->activeDocument->expiry_status === 'expired',
                                ])>
                                    @if ($this->activeDocument->expiry_status === 'expired')
                                        {{ __('Expired') }} {{ $this->activeDocument->expiry_date->format('d M Y') }}
                                    @elseif ($this->activeDocument->expiry_status === 'expiring_soon')
                                        {{ __('Expiring') }} {{ $this->activeDocument->expiry_date->format('d M Y') }}
                                    @else
                                        {{ __('Valid until') }} {{ $this->activeDocument->expiry_date->format('d M Y') }}
                                    @endif
                                </span>
                            @endif

                            <div>
                                <h4 class="text-xs font-semibold uppercase tracking-wide text-stone-500 mb-1.5">{{ __('Why this matters') }}</h4>
                                <p class="text-sm text-stone-600">{{ $guidance['why'] }}</p>
                            </div>

                            <div>
                                <h4 class="text-xs font-semibold uppercase tracking-wide text-stone-500 mb-1.5">{{ __('Requirements') }}</h4>
                                <ul class="space-y-1.5">
                                    @foreach ($guidance['rules'] as $rule)
                                        <li class="flex items-start gap-2 text-sm text-stone-600">
                                            <span class="mt-[7px] w-1 h-1 rounded-full bg-accent-400 shrink-0"></span>
                                            {{ $rule }}
                                        </li>
                                    @endforeach
                                </ul>
                                <a href="{{ $guidance['source']['url'] }}" target="_blank" rel="noopener"
                                   class="mt-2 inline-block text-xs text-stone-400 hover:text-stone-600 underline underline-offset-2 transition-colors duration-150">
                                    {{ __('Source') }}: {{ $guidance['source']['label'] }}
                                </a>
                            </div>

                            <div class="border-t border-stone-100 pt-4 space-y-3">
                                <h4 class="text-xs font-semibold uppercase tracking-wide text-stone-500">{{ __('Uploaded File') }}</h4>
                                @if ($fileExists)
                                    @if (in_array($fileExt, ['jpg', 'jpeg', 'png', 'webp', 'gif']))
                                        <img src="{{ route('documents.file', $this->activeDocument) }}" alt="{{ $this->activeCategory->label() }}" class="w-full rounded-lg ring-1 ring-stone-900/5">
                                    @elseif ($fileExt === 'pdf')
                                        <iframe src="{{ route('documents.file', $this->activeDocument) }}" class="w-full h-80 rounded-lg ring-1 ring-stone-900/5" title="{{ $this->activeCategory->label() }}"></iframe>
                                    @else
                                        <a href="{{ route('documents.file', $this->activeDocument) }}" target="_blank" rel="noopener"
                                           class="inline-flex items-center gap-1.5 text-sm font-medium text-accent-700 hover:text-accent-900 transition-colors duration-150">
                                            {{ __('Open file') }}
                                        </a>
                                    @endif
                                @else
                                    <p class="text-sm text-stone-400 italic">{{ __('No file on record for this demo document.') }}</p>
                                @endif
                            </div>

                            @if ($this->activeDocument->status->value === 'pending')
                                <div class="border-t border-stone-100 pt-4 space-y-2.5">
                                    <h4 class="text-xs font-semibold uppercase tracking-wide text-stone-500">{{ __('Decision') }}</h4>
                                    <textarea wire:model="notes.{{ $activeCategoryValue }}"
                                              class="border-stone-300 bg-stone-50/50 focus:bg-white focus:border-accent-400 focus:ring-accent-400 rounded-lg shadow-sm block w-full text-sm transition-colors duration-200"
                                              rows="2" placeholder="{{ __('Reason (required if rejecting)') }}"></textarea>
                                    <x-input-error :messages="$errors->get('notes.'.$activeCategoryValue)" />

                                    <div class="flex gap-2">
                                        <x-primary-button wire:click="approve({{ $this->activeDocument->id }})">{{ __('Approve') }}</x-primary-button>
                                        <x-danger-button wire:click="reject({{ $this->activeDocument->id }})">{{ __('Reject') }}</x-danger-button>
                                    </div>
                                </div>
                            @elseif ($this->activeDocument->status->value === 'rejected' && $this->activeDocument->notes)
                                <div class="border-t border-stone-100 pt-4">
                                    <p class="text-sm text-rose-700">{{ __('Reason') }}: {{ $this->activeDocument->notes }}</p>
                                </div>
                            @endif
                        </div>
                    @else
                        <div class="bg-white shadow-card ring-1 ring-stone-900/5 rounded-2xl p-8 text-center text-stone-400 text-sm">
                            {{ __('Select a document to review it, or preview the public profile.') }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endif
</div>
