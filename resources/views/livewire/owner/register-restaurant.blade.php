<div>
    @if ($existing)
        <div class="grid grid-cols-1 lg:grid-cols-[420px_minmax(0,1fr)] gap-6 items-start">
            <!-- Left column -->
            <div class="space-y-6 min-w-0">
                <div class="bg-white overflow-hidden shadow-card ring-1 ring-stone-900/5 rounded-2xl">
                    <div class="p-8 text-stone-900">
                        @if ($editingDetails)
                            <form wire:submit="updateDetails" class="space-y-4">
                                <h3 class="font-serif text-xl font-semibold">{{ __('Edit Restaurant Details') }}</h3>

                                <div>
                                    <x-input-label for="edit-name" :value="__('Restaurant Name')" />
                                    <x-text-input wire:model="name" id="edit-name" class="block mt-1.5 w-full" type="text" required />
                                    <x-input-error :messages="$errors->get('name')" class="mt-2" />
                                </div>

                                <div>
                                    <x-input-label for="edit-address" :value="__('Address')" />
                                    <x-text-input wire:model="address" id="edit-address" class="block mt-1.5 w-full" type="text" required />
                                    <x-input-error :messages="$errors->get('address')" class="mt-2" />
                                </div>

                                <div>
                                    <x-input-label for="edit-fssai" :value="__('FSSAI License Number')" />
                                    <x-text-input wire:model="fssai_license_no" id="edit-fssai" class="block mt-1.5 w-full" type="text" required maxlength="20" />
                                    <x-input-error :messages="$errors->get('fssai_license_no')" class="mt-2" />
                                </div>

                                <div>
                                    <x-input-label for="edit-category" :value="__('Category')" />
                                    <select wire:model="category" id="edit-category" class="border-stone-300 bg-stone-50/50 focus:bg-white focus:border-accent-400 focus:ring-accent-400 rounded-lg shadow-sm block mt-1.5 w-full transition-colors duration-200" required>
                                        @foreach (\App\Livewire\Owner\RegisterRestaurant::CATEGORIES as $option)
                                            <option value="{{ $option }}">{{ $option }}</option>
                                        @endforeach
                                    </select>
                                    <x-input-error :messages="$errors->get('category')" class="mt-2" />
                                </div>

                                <div class="flex items-center gap-3 pt-2">
                                    <x-primary-button>{{ __('Save Changes') }}</x-primary-button>
                                    <x-secondary-button type="button" wire:click="cancelEditing">{{ __('Cancel') }}</x-secondary-button>
                                </div>
                            </form>
                        @else
                            <div class="flex items-start justify-between gap-3">
                                <div class="space-y-2 min-w-0">
                                    <h3 class="font-serif text-xl font-semibold">{{ $existing->name }}</h3>
                                    <p class="text-sm text-stone-600">{{ $existing->address }}</p>
                                    <p class="text-sm text-stone-600">{{ __('FSSAI License') }}: {{ $existing->fssai_license_no }}</p>
                                    <p class="text-sm text-stone-600">{{ __('Category') }}: {{ $existing->category }}</p>
                                    <span class="inline-block px-2.5 py-1 text-xs font-medium rounded-full bg-stone-100 text-stone-700">
                                        {{ __('Status') }}: {{ str($existing->status->value)->replace('_', ' ')->title() }}
                                    </span>
                                </div>
                                <x-secondary-button type="button" wire:click="startEditing" class="shrink-0">
                                    {{ __('Edit Details') }}
                                </x-secondary-button>
                            </div>

                            <div class="pt-3">
                                <button type="button" wire:click="openPreview"
                                        class="inline-flex items-center gap-1.5 text-sm font-medium text-accent-700 hover:text-accent-900 transition-colors duration-150">
                                    {{ __('Preview Public Profile') }}
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                    </svg>
                                </button>
                            </div>
                        @endif
                    </div>
                </div>

                @php
                    $approvedCount = $existing->documents->where('status', \App\Enums\DocumentStatus::Approved)->count();
                    $pendingCount = $existing->documents->where('status', \App\Enums\DocumentStatus::Pending)->count();
                    $rejectedDocs = $existing->documents->where('status', \App\Enums\DocumentStatus::Rejected);
                @endphp

                <div class="grid grid-cols-3 gap-4">
                    <x-stat-card label="{{ __('Approved') }}" :value="$approvedCount" />
                    <x-stat-card label="{{ __('Pending') }}" :value="$pendingCount" />
                    <x-stat-card label="{{ __('Rejected') }}" :value="$rejectedDocs->count()" :accent="$rejectedDocs->count() > 0" />
                </div>

                <div class="bg-white overflow-hidden shadow-card ring-1 ring-stone-900/5 rounded-2xl">
                    <div class="p-8 text-stone-900">
                        <h3 class="font-serif text-xl font-semibold mb-2">{{ __('Daily Hygiene Log') }}</h3>
                        <p class="text-sm text-stone-500 mb-4">{{ __('Log today\'s cleaning checklist with photo evidence — shown publicly on your restaurant profile.') }}</p>
                        <a href="{{ route('restaurant.activity-log') }}" wire:navigate
                           class="inline-flex items-center gap-1.5 text-sm font-medium text-accent-700 hover:text-accent-900 transition-colors duration-150">
                            {{ __('Open Daily Log') }}
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                            </svg>
                        </a>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow-card ring-1 ring-stone-900/5 rounded-2xl">
                    <div class="p-8 text-stone-900">
                        <h3 class="font-serif text-xl font-semibold mb-2">{{ __('QR Code') }}</h3>
                        <p class="text-sm text-stone-500 mb-4">{{ __('Print this and display it at your premises — scanning it opens your public profile with no login needed.') }}</p>
                        <button type="button" wire:click="downloadQr"
                                class="inline-flex items-center gap-1.5 text-sm font-medium text-accent-700 hover:text-accent-900 transition-colors duration-150">
                            {{ __('Download QR Code') }}
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                            </svg>
                        </button>
                    </div>
                </div>

                @if ($rejectedDocs->isNotEmpty())
                    <div class="bg-rose-50 ring-1 ring-rose-200 rounded-2xl p-6">
                        <h3 class="font-serif text-lg font-semibold text-rose-900 mb-3">{{ __('Needs Attention') }}</h3>
                        <div class="space-y-2">
                            @foreach ($rejectedDocs as $doc)
                                <p class="text-sm text-rose-800">
                                    <span class="font-medium">{{ $doc->category->label() }}:</span>
                                    {{ $doc->notes }}
                                </p>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="bg-white overflow-hidden shadow-card ring-1 ring-stone-900/5 rounded-2xl">
                    <div class="p-8 text-stone-900">
                        <h3 class="font-serif text-xl font-semibold mb-2">{{ __('Compliance Documents') }}</h3>
                        <p class="text-sm text-stone-500 mb-4">{{ __('Click a document to see its requirements, view what you uploaded, or upload it.') }}</p>

                        @foreach ($categories as $docCategory)
                            @php $document = $existing->documents->firstWhere('category', $docCategory); @endphp
                            <button type="button" wire:click="openDocument('{{ $docCategory->value }}')"
                                    @class([
                                        'w-full text-left border-t border-stone-100 px-3 -mx-3 py-4 first:border-t-0 rounded-lg transition-colors duration-150',
                                        'bg-accent-50/60' => $activeCategoryValue === $docCategory->value,
                                        'hover:bg-stone-50' => $activeCategoryValue !== $docCategory->value,
                                    ])>
                                <div class="flex items-center justify-between gap-3">
                                    <span class="text-sm font-medium text-stone-800">{{ $docCategory->label() }}</span>
                                    @if ($document)
                                        <span @class([
                                            'shrink-0 inline-block px-2.5 py-1 text-xs font-medium rounded-full',
                                            'bg-amber-50 text-amber-700' => $document->status->value === 'pending',
                                            'bg-emerald-50 text-emerald-700' => $document->status->value === 'approved',
                                            'bg-rose-50 text-rose-700' => $document->status->value === 'rejected',
                                        ])>
                                            {{ ucfirst($document->status->value) }}
                                        </span>
                                    @else
                                        <span class="shrink-0 inline-block px-2.5 py-1 text-xs font-medium rounded-full bg-stone-100 text-stone-500">
                                            {{ __('Not submitted') }}
                                        </span>
                                    @endif
                                </div>
                            </button>
                        @endforeach
                    </div>
                </div>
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
                            @livewire('public.restaurant-profile', ['restaurant' => $existing, 'embedded' => true], key('owner-preview-'.$existing->id))
                        </div>
                    </div>
                @elseif ($panel === 'document' && $this->activeCategory)
                    @php
                        $guidance = $this->activeCategory->guidance();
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

                        <div>
                            @if ($this->activeDocument)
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
                                @if ($this->activeDocument->status->value === 'rejected' && $this->activeDocument->notes)
                                    <p class="text-sm text-rose-700 mt-2">{{ __('Officer note') }}: {{ $this->activeDocument->notes }}</p>
                                @endif
                            @else
                                <span class="inline-block px-2.5 py-1 text-xs font-medium rounded-full bg-stone-100 text-stone-500">
                                    {{ __('Not submitted') }}
                                </span>
                            @endif
                        </div>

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
                            <h4 class="text-xs font-semibold uppercase tracking-wide text-stone-500">{{ __('Photos') }}</h4>
                            <x-document-photo-gallery :photos="$this->activeDocument?->photos ?? collect()" />

                            <div class="flex flex-col gap-3 pt-1">
                                <input type="file" wire:model="uploads.{{ $activeCategoryValue }}" multiple accept="image/*"
                                       class="min-w-0 max-w-full text-sm text-stone-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-medium file:bg-stone-100 file:text-stone-700 hover:file:bg-stone-200 file:transition-colors">
                                <x-input-error :messages="$errors->get('uploads.'.$activeCategoryValue)" />
                                <x-input-error :messages="$errors->get('uploads.'.$activeCategoryValue.'.*')" />

                                <div>
                                    <x-input-label for="caption-{{ $activeCategoryValue }}" :value="__('Description (optional)')" />
                                    <x-text-input wire:model="captions.{{ $activeCategoryValue }}" id="caption-{{ $activeCategoryValue }}"
                                                  type="text" class="block mt-1.5 w-full text-sm"
                                                  placeholder="{{ __('e.g. staff member name, lab/agency, or what the photos show') }}" />
                                    <x-input-error :messages="$errors->get('captions.'.$activeCategoryValue)" class="mt-1" />
                                </div>

                                <div>
                                    <x-input-label for="expiry-date-{{ $activeCategoryValue }}" :value="__('Expiry Date (optional)')" />
                                    <input type="date" wire:model="expiryDates.{{ $activeCategoryValue }}" id="expiry-date-{{ $activeCategoryValue }}"
                                           class="border-stone-300 bg-stone-50/50 focus:bg-white focus:border-accent-400 focus:ring-accent-400 rounded-lg shadow-sm text-sm mt-1.5 transition-colors duration-200">
                                    <x-input-error :messages="$errors->get('expiryDates.'.$activeCategoryValue)" class="mt-1" />
                                </div>

                                <x-secondary-button wire:click="uploadDocument('{{ $activeCategoryValue }}')" wire:loading.attr="disabled" class="self-start">
                                    {{ __('Add Photos') }}
                                </x-secondary-button>
                            </div>
                        </div>
                    </div>
                @else
                    <div class="bg-white shadow-card ring-1 ring-stone-900/5 rounded-2xl p-8 text-center text-stone-400 text-sm">
                        {{ __('Select a document to see its requirements, or preview your public profile.') }}
                    </div>
                @endif
            </div>
        </div>
    @else
        <form wire:submit="register" class="max-w-3xl bg-white overflow-hidden shadow-card ring-1 ring-stone-900/5 rounded-2xl p-8 space-y-5">
            <h3 class="font-serif text-xl font-semibold text-stone-900">{{ __('Register Your Restaurant') }}</h3>

            <div>
                <x-input-label for="name" :value="__('Restaurant Name')" />
                <x-text-input wire:model="name" id="name" class="block mt-1.5 w-full" type="text" required autofocus />
                <x-input-error :messages="$errors->get('name')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="address" :value="__('Address')" />
                <x-text-input wire:model="address" id="address" class="block mt-1.5 w-full" type="text" required />
                <x-input-error :messages="$errors->get('address')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="fssai_license_no" :value="__('FSSAI License Number')" />
                <x-text-input wire:model="fssai_license_no" id="fssai_license_no" class="block mt-1.5 w-full" type="text" required maxlength="20" />
                <x-input-error :messages="$errors->get('fssai_license_no')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="category" :value="__('Category')" />
                <select wire:model="category" id="category" class="border-stone-300 bg-stone-50/50 focus:bg-white focus:border-accent-400 focus:ring-accent-400 rounded-lg shadow-sm block mt-1.5 w-full transition-colors duration-200" required>
                    <option value="">{{ __('Select a category') }}</option>
                    @foreach (\App\Livewire\Owner\RegisterRestaurant::CATEGORIES as $option)
                        <option value="{{ $option }}">{{ $option }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('category')" class="mt-2" />
            </div>

            <div class="flex items-center justify-end pt-2">
                <x-primary-button>{{ __('Register Restaurant') }}</x-primary-button>
            </div>
        </form>
    @endif
</div>
