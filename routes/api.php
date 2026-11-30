<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BookingApiController;
use App\Http\Controllers\Api\HotelApiController;
use App\Http\Controllers\Api\PromoCodeApiController;
use App\Http\Controllers\Api\TourApiController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // Публічні маршрути автентифікації та перегляду турів
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/tours', [TourApiController::class, 'index']);
    Route::get('/tours/{tour}', [TourApiController::class, 'show']);

    // Захищені маршрути
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/user', fn (Request $request) => $request->user());
        Route::post('/logout', [AuthController::class, 'logout']);

        Route::post('/tours', [TourApiController::class, 'store']);
        Route::put('/tours/{tour}', [TourApiController::class, 'update']);
        Route::delete('/tours/{tour}', [TourApiController::class, 'destroy']);

        Route::apiResource('hotels', HotelApiController::class);
        Route::apiResource('promo-codes', PromoCodeApiController::class);
        Route::apiResource('bookings', BookingApiController::class);
    });
});
