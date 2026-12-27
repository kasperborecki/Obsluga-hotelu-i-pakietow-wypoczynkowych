<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'hotel')->name('home');
Route::view('/staff', 'hotel')->name('hotel.staff');
Route::view('/reservations/{id}', 'hotel')->name('hotel.reservations.show');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';
