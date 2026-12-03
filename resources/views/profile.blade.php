<x-app-layout>
    <x-slot name="header">
        <h2 class="font-serif font-semibold text-2xl text-stone-900 leading-tight">
            {{ __('Profile') }}
        </h2>
    </x-slot>

    <div class="py-10">
        <div class="px-4 sm:px-6 lg:px-8 xl:px-12 space-y-6">
            <div class="p-6 sm:p-8 bg-white shadow-card ring-1 ring-stone-900/5 sm:rounded-2xl">
                <div class="max-w-xl">
                    <livewire:profile.update-profile-information-form />
                </div>
            </div>

            <div class="p-6 sm:p-8 bg-white shadow-card ring-1 ring-stone-900/5 sm:rounded-2xl">
                <div class="max-w-xl">
                    <livewire:profile.update-password-form />
                </div>
            </div>

            <div class="p-6 sm:p-8 bg-white shadow-card ring-1 ring-stone-900/5 sm:rounded-2xl">
                <div class="max-w-xl">
                    <livewire:profile.delete-user-form />
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
