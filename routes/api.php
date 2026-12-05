<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BookingApiController;
use App\Http\Controllers\Api\V1\HotelApiController;
use App\Http\Controllers\Api\V1\PromoCodeApiController;
use App\Http\Controllers\Api\V1\TourApiController;
use App\Http\Controllers\HealthCheckController;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthCheckController::class)->name('api.health');

Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::post('/register', [AuthController::class, 'register'])->name('register');
    Route::post('/login', [AuthController::class, 'login'])->name('login');

    // Публічне читання турів
    Route::apiResource('tours', TourApiController::class)->only(['index', 'show']);

    // Захищені маршрути (Sanctum)
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/user', [AuthController::class, 'user'])->name('user');
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

        Route::apiResource('tours', TourApiController::class)->except(['index', 'show']);
        Route::apiResource('hotels', HotelApiController::class);
        Route::apiResource('promo-codes', PromoCodeApiController::class);
        Route::apiResource('bookings', BookingApiController::class);
    });
});
