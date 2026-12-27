<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\OAuthTokenController;
use App\Http\Controllers\Api\V1\AvailabilityController;
use App\Http\Controllers\Api\V1\InternalReservationController;
use App\Http\Controllers\Api\V1\PackageController;
use App\Http\Controllers\Api\V1\ReservationController;
use App\Http\Controllers\Api\V1\RoomController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:10,1')->group(function (): void {
    Route::post('/api/auth/register', [AuthController::class, 'register'])->name('api.auth.register');
    Route::post('/api/auth/login', [AuthController::class, 'login'])->name('api.auth.login');
    Route::post('/oauth/token', [OAuthTokenController::class, 'issue'])->name('oauth.token');
});

Route::prefix('/api/v1')->middleware('throttle:60,1')->group(function (): void {
    Route::get('/rooms', [RoomController::class, 'index'])->name('api.v1.rooms.index');
    Route::get('/packages', [PackageController::class, 'index'])->name('api.v1.packages.index');
    Route::get('/availability', [AvailabilityController::class, 'index'])->name('api.v1.availability.index');

    Route::middleware('api.token')->group(function (): void {
        Route::get('/staff/reservations', [ReservationController::class, 'indexForStaff'])
            ->middleware('api.operation:staff-list')
            ->name('api.v1.staff.reservations.index');
        Route::post('/reservations', [ReservationController::class, 'store'])
            ->middleware('api.operation:create')
            ->name('api.v1.reservations.store');
        Route::get('/reservations/{id}', [ReservationController::class, 'show'])
            ->middleware('api.operation:read')
            ->name('api.v1.reservations.show');
        Route::get('/reservations/{id}/confirmation', [ReservationController::class, 'confirmation'])
            ->middleware('api.operation:confirmation')
            ->name('api.v1.reservations.confirmation');
        Route::delete('/reservations/{id}', [ReservationController::class, 'destroy'])
            ->middleware('api.operation:cancel')
            ->name('api.v1.reservations.destroy');
    });
});

Route::prefix('/internal/v1')->middleware(['api.token', 'throttle:60,1'])->group(function (): void {
    Route::post('/reservations/{id}/partner-cancellations', [InternalReservationController::class, 'cancelPartnerServices'])
        ->middleware('api.operation:internal-partner-cancel')
        ->name('internal.v1.reservations.partner-cancellations');
    Route::post('/reservations/{id}/voucher-redemption', [InternalReservationController::class, 'redeemVoucher'])
        ->middleware('api.operation:internal-voucher-redeem')
        ->name('internal.v1.reservations.voucher-redemption');
});
