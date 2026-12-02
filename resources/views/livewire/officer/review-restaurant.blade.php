<div class="max-w-3xl space-y-6">
    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
        <div class="p-6 text-gray-900 space-y-2">
            <h3 class="text-lg font-semibold">{{ $restaurant->name }}</h3>
            <p class="text-sm text-gray-600">{{ $restaurant->address }}</p>
            <p class="text-sm text-gray-600">{{ __('FSSAI License') }}: {{ $restaurant->fssai_license_no }}</p>
            <p class="text-sm text-gray-600">{{ __('Owner') }}: {{ $restaurant->owner->name }}</p>
            <span class="inline-block px-2 py-1 text-xs font-medium rounded bg-gray-100 text-gray-700">
                {{ __('Status') }}: {{ str($restaurant->status->value)->replace('_', ' ')->title() }}
            </span>
        </div>
    </div>

    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
        <div class="p-6 text-gray-900 space-y-5">
            <h3 class="text-lg font-semibold">{{ __('Documents') }}</h3>

            @forelse ($restaurant->documents as $document)
                <div class="border-t pt-4 first:border-t-0 first:pt-0">
                    <div class="flex items-center justify-between">
                        <span class="text-sm font-medium">{{ $document->category->label() }}</span>
                        <span @class([
                            'inline-block px-2 py-1 text-xs font-medium rounded',
                            'bg-yellow-100 text-yellow-800' => $document->status->value === 'pending',
                            'bg-green-100 text-green-800' => $document->status->value === 'approved',
                            'bg-red-100 text-red-800' => $document->status->value === 'rejected',
                        ])>
                            {{ ucfirst($document->status->value) }}
                        </span>
                    </div>

                    <p class="text-sm text-gray-500 mt-1">{{ basename($document->file_path) }}</p>

                    @if ($document->status->value === 'pending')
                        <div class="mt-3 space-y-2">
                            <textarea wire:model="notes.{{ $document->category->value }}"
                                      class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm block w-full text-sm"
                                      rows="2" placeholder="{{ __('Reason (required if rejecting)') }}"></textarea>
                            <x-input-error :messages="$errors->get('notes.'.$document->category->value)" />

                            <div class="flex gap-2">
                                <x-primary-button wire:click="approve({{ $document->id }})">{{ __('Approve') }}</x-primary-button>
                                <x-danger-button wire:click="reject({{ $document->id }})">{{ __('Reject') }}</x-danger-button>
                            </div>
                        </div>
                    @elseif ($document->status->value === 'rejected' && $document->notes)
                        <p class="text-sm text-red-600 mt-1">{{ __('Reason') }}: {{ $document->notes }}</p>
                    @endif
                </div>
            @empty
                <p class="text-sm text-gray-500">{{ __('No documents submitted yet.') }}</p>
            @endforelse
        </div>
    </div>

    @if ($restaurant->status->value !== 'verified')
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
            <div class="p-6 text-gray-900 space-y-3">
                <h3 class="text-lg font-semibold">{{ __('Finalize') }}</h3>
                <p class="text-sm text-gray-500">{{ __('All document categories must be approved before verifying.') }}</p>

                <div>
                    <x-input-label for="rating" :value="__('Rating (1-5)')" />
                    <select wire:model="rating" id="rating" class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm mt-1">
                        <option value="">{{ __('Select') }}</option>
                        @for ($i = 1; $i <= 5; $i++)
                            <option value="{{ $i }}">{{ $i }}</option>
                        @endfor
                    </select>
                    <x-input-error :messages="$errors->get('rating')" class="mt-2" />
                    <x-input-error :messages="$errors->get('verify')" class="mt-2" />
                </div>

                <x-primary-button wire:click="markVerified">{{ __('Mark Verified') }}</x-primary-button>
            </div>
        </div>
    @endif
</div>
