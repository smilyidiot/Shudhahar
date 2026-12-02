<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Dashboard') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @if (auth()->user()->hasRole('owner'))
                @livewire('owner.register-restaurant')
            @else
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 text-gray-900">
                        @if (auth()->user()->hasRole('officer'))
                            {{ __('Officer dashboard — jurisdiction review queue coming soon.') }}
                        @elseif (auth()->user()->hasRole('admin'))
                            {{ __('Admin dashboard — jurisdiction and officer management coming soon.') }}
                        @else
                            {{ __('Welcome — restaurant search coming soon.') }}
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
