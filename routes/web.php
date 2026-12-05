<?php

use App\Http\Controllers\HealthCheckController;
use App\Http\Controllers\Web\BookingController;
use App\Http\Controllers\Web\HotelController;
use App\Http\Controllers\Web\PaymentController;
use App\Http\Controllers\Web\PromoCodeController;
use App\Http\Controllers\Web\TourController;
use App\Http\Controllers\Web\VoucherController;
use App\Http\Controllers\Web\WebAuthController;
use Illuminate\Support\Facades\Route;

Route::get('/', [TourController::class, 'home'])->name('home');
Route::get('/health', HealthCheckController::class)->name('health');

Route::middleware('guest')->group(function () {
    Route::get('/login', [WebAuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [WebAuthController::class, 'login']);
    Route::get('/register', [WebAuthController::class, 'showRegisterForm'])->name('register');
    Route::post('/register', [WebAuthController::class, 'register']);
});

Route::post('/logout', [WebAuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware('auth')->group(function () {
    Route::resource('tours', TourController::class)->except(['index', 'show']);
    Route::resource('hotels', HotelController::class);
    Route::resource('bookings', BookingController::class);
    Route::resource('promo-codes', PromoCodeController::class)->except(['show']);

    Route::prefix('bookings')->name('bookings.')->group(function () {
        Route::post('/{booking}/cancel', [BookingController::class, 'cancel'])
            ->whereNumber('booking')
            ->name('cancel');
        Route::post('/calculate', [BookingController::class, 'calculateTotal'])
            ->name('calculate');
        Route::post('/promo', [BookingController::class, 'applyPromoCode'])
            ->name('promo');
        Route::post('/{booking}/confirm/{managerId}', [BookingController::class, 'confirmByManager'])
            ->whereNumber(['booking', 'managerId'])
            ->name('confirm');
    });

    Route::post('/payments/{bookingId}/process', [PaymentController::class, 'process'])
        ->whereNumber('bookingId')
        ->name('payments.process');

    Route::post('/vouchers/{bookingId}/generate', [VoucherController::class, 'generate'])
        ->whereNumber('bookingId')
        ->name('vouchers.generate');
    Route::get('/vouchers/{voucherId}/download', [VoucherController::class, 'download'])
        ->whereNumber('voucherId')
        ->name('vouchers.download');
});

Route::resource('tours', TourController::class)
    ->only(['index', 'show'])
    ->whereNumber('tour');

Route::post('/payments/webhook', [PaymentController::class, 'webhook'])
    ->name('payments.webhook');
