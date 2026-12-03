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
        <div class="min-h-screen grid lg:grid-cols-2 bg-stone-50">
            <!-- Brand panel -->
            <div class="hidden lg:flex flex-col items-center justify-center bg-stone-900 px-12 py-16">
                <x-brand-illustration />
                <p class="mt-8 font-serif text-xl text-stone-100 text-center max-w-sm">
                    {{ __('Pure food, honestly verified.') }}
                </p>
                <p class="mt-3 text-sm text-stone-400 text-center max-w-sm">
                    {{ __('Every restaurant on ShudhAhar is backed by inspected, documented compliance you can actually see.') }}
                </p>
            </div>

            <!-- Form panel -->
            <div class="flex flex-col items-center justify-center px-6 py-10 sm:py-0">
                <div class="w-full sm:max-w-md">
                    <div class="mb-8 lg:hidden text-center">
                        <a href="/" wire:navigate>
                            <x-application-logo size="text-2xl" class="text-stone-900" />
                        </a>
                    </div>

                    <div class="w-full px-8 py-8 bg-white shadow-card ring-1 ring-stone-900/5 rounded-2xl">
                        {{ $slot }}
                    </div>

                    <p class="mt-6 text-center text-sm">
                        <a href="{{ route('restaurants.index') }}" wire:navigate class="font-medium text-accent-700 hover:text-accent-900 transition-colors duration-150">
                            {{ __('Browse verified restaurants without an account') }}
                        </a>
                    </p>
                </div>
            </div>
        </div>
    </body>
</html>
