<div class="max-w-xl">
    @if ($existing)
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
            <div class="p-6 text-gray-900 space-y-2">
                <h3 class="text-lg font-semibold">{{ $existing->name }}</h3>
                <p class="text-sm text-gray-600">{{ $existing->address }}</p>
                <p class="text-sm text-gray-600">{{ __('FSSAI License') }}: {{ $existing->fssai_license_no }}</p>
                <p class="text-sm text-gray-600">{{ __('Category') }}: {{ $existing->category }}</p>
                <span class="inline-block px-2 py-1 text-xs font-medium rounded bg-gray-100 text-gray-700">
                    {{ __('Status') }}: {{ str($existing->status->value)->replace('_', ' ')->title() }}
                </span>
            </div>
        </div>
    @else
        <form wire:submit="register" class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6 space-y-4">
            <div>
                <x-input-label for="name" :value="__('Restaurant Name')" />
                <x-text-input wire:model="name" id="name" class="block mt-1 w-full" type="text" required autofocus />
                <x-input-error :messages="$errors->get('name')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="address" :value="__('Address')" />
                <x-text-input wire:model="address" id="address" class="block mt-1 w-full" type="text" required />
                <x-input-error :messages="$errors->get('address')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="fssai_license_no" :value="__('FSSAI License Number (14 digits)')" />
                <x-text-input wire:model="fssai_license_no" id="fssai_license_no" class="block mt-1 w-full" type="text" required maxlength="14" />
                <x-input-error :messages="$errors->get('fssai_license_no')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="category" :value="__('Category')" />
                <select wire:model="category" id="category" class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm block mt-1 w-full" required>
                    <option value="">{{ __('Select a category') }}</option>
                    @foreach (\App\Livewire\Owner\RegisterRestaurant::CATEGORIES as $option)
                        <option value="{{ $option }}">{{ $option }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('category')" class="mt-2" />
            </div>

            <div class="flex items-center justify-end">
                <x-primary-button>{{ __('Register Restaurant') }}</x-primary-button>
            </div>
        </form>
    @endif
</div>
