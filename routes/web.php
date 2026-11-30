<?php

use App\Http\Controllers\BookingController;
use App\Http\Controllers\HotelController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PromoCodeController;
use App\Http\Controllers\TourController;
use App\Http\Controllers\VoucherController;
use App\Http\Controllers\WebAuthController;
use Illuminate\Support\Facades\Route;

Route::get('/', [TourController::class, 'home'])->name('home');

// 1. Службовий маршрут перевірки стану системи (Health Check)
Route::get('/health', fn () => response()->json([
    'status' => 'OK',
    'service' => 'Turahentsiya API',
    'timestamp' => now(),
]));

// 2. Маршрути автентифікації для гостей
Route::middleware('guest')->group(function () {
    Route::get('/login', [WebAuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [WebAuthController::class, 'login']);
    Route::get('/register', [WebAuthController::class, 'showRegisterForm'])->name('register');
    Route::post('/register', [WebAuthController::class, 'register']);
});

Route::post('/logout', [WebAuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// 3. Захищені маршрути 
Route::middleware('auth')->group(function () {
    Route::resource('tours', TourController::class)->except(['index', 'show']);
    Route::resource('hotels', HotelController::class);
    Route::resource('bookings', BookingController::class);
    Route::resource('promo-codes', PromoCodeController::class)->except(['show']);

    // Додаткові маршрути бронювань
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

    // Оплати та ваучери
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

// 4. Публічні маршрути перегляду турів (доступні гостям)
Route::resource('tours', TourController::class)
    ->only(['index', 'show'])
    ->whereNumber('tour');


Route::post('/payments/webhook', [PaymentController::class, 'webhook'])
    ->name('payments.webhook');