<?php

use App\Http\Controllers\DocumentPhotoFileController;
use App\Http\Controllers\HygieneActivityPhotoController;
use App\Http\Controllers\RestaurantQrCodeController;
use App\Livewire\Officer\ReviewQueue;
use App\Livewire\Officer\ReviewRestaurant;
use App\Livewire\Owner\DailyActivityLog;
use App\Livewire\Owner\RegisterRestaurant;
use App\Livewire\Public\RestaurantProfile;
use App\Livewire\Public\SearchRestaurants;
use App\Livewire\RestaurantDirectory;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
})->name('home');

// Public — no auth required, open to anyone.
Route::get('restaurants', SearchRestaurants::class)->name('restaurants.index');
Route::get('restaurants/{restaurant:public_token}', RestaurantProfile::class)->name('restaurants.show');
Route::get('restaurants/{restaurant:public_token}/qr-code', RestaurantQrCodeController::class)->name('restaurants.qr-code');
Route::get('hygiene-photos/{hygieneActivityPhoto}', HygieneActivityPhotoController::class)->name('hygiene-photos.show');
Route::get('document-photos/{documentPhoto}', DocumentPhotoFileController::class)->name('document-photos.show');

Route::view('dashboard', 'dashboard')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

// Any authenticated role — directory visibility, document access still
// gated per-role inside the drawer (officer review vs public preview).
Route::get('restaurants-directory', RestaurantDirectory::class)
    ->middleware(['auth', 'verified'])
    ->name('restaurants.directory');

Route::get('restaurant/register', RegisterRestaurant::class)
    ->middleware(['auth', 'verified', 'role:owner'])
    ->name('restaurant.register');

Route::get('restaurant/activity-log', DailyActivityLog::class)
    ->middleware(['auth', 'verified', 'role:owner'])
    ->name('restaurant.activity-log');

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
