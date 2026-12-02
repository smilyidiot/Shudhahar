<?php

use App\Livewire\Owner\RegisterRestaurant;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome');

Route::view('dashboard', 'dashboard')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::get('restaurant/register', RegisterRestaurant::class)
    ->middleware(['auth', 'verified', 'role:owner'])
    ->name('restaurant.register');

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

require __DIR__.'/auth.php';
