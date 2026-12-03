<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700|playfair-display:500,600,700&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-stone-800 antialiased">
        <div class="min-h-screen bg-stone-50">
            <nav class="bg-white border-b border-stone-900/5">
                <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
                    <a href="{{ route('restaurants.index') }}" wire:navigate>
                        <x-application-logo size="text-xl" class="text-stone-900" />
                    </a>

                    <div class="flex items-center gap-4">
                        @auth
                            <a href="{{ route('dashboard') }}" wire:navigate class="text-sm font-medium text-stone-600 hover:text-accent-700 transition-colors duration-150">
                                {{ __('Dashboard') }}
                            </a>
                        @else
                            <a href="{{ route('login') }}" wire:navigate class="text-sm font-medium text-stone-600 hover:text-accent-700 transition-colors duration-150">
                                {{ __('Log in') }}
                            </a>
                            <a href="{{ route('register') }}" wire:navigate class="text-sm font-medium text-white bg-stone-900 hover:bg-accent-600 rounded-lg px-4 py-2 transition-colors duration-200">
                                {{ __('Register') }}
                            </a>
                        @endauth
                    </div>
                </div>
            </nav>

            <main>
                {{ $slot }}
            </main>
        </div>
    </body>
</html>
