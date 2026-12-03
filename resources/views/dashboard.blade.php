<x-app-layout>
    <x-slot name="header">
        <h2 class="font-serif font-semibold text-2xl text-stone-900 leading-tight">
            {{ __('Dashboard') }}
        </h2>
    </x-slot>

    <div class="py-10">
        <div class="px-4 sm:px-6 lg:px-8 xl:px-12">
            @if (auth()->user()->hasRole('owner'))
                @livewire('owner.register-restaurant')
            @else
                @livewire('dashboard.overview')
            @endif
        </div>
    </div>
</x-app-layout>
