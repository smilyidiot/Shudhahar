<?php

use App\Livewire\Officer\ReviewQueue;
use App\Livewire\Officer\ReviewRestaurant;
use App\Livewire\Owner\RegisterRestaurant;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome');

Route::view('dashboard', 'dashboard')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::get('restaurant/register', RegisterRestaurant::class)
    ->middleware(['auth', 'verified', 'role:owner'])
    ->name('restaurant.register');

Route::get('officer/queue', ReviewQueue::class)
    ->middleware(['auth', 'verified', 'role:officer'])
    ->name('officer.queue');

Route::get('officer/restaurants/{restaurant}/review', ReviewRestaurant::class)
    ->middleware(['auth', 'verified', 'role:officer'])
    ->name('officer.restaurants.review');

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

require __DIR__.'/auth.php';
