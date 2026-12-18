<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BarberController;
use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\ServiceController;
use App\Http\Controllers\Api\VoucherController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Hafer Barber Shop — API Routes
|--------------------------------------------------------------------------
| Prefix  : /api
| Version : v1
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(function () {

    // ─── Public (tidak butuh auth) ────────────────────────────
    Route::prefix('auth')->group(function () {
        Route::post('register', [AuthController::class, 'register']);
        Route::post('login',    [AuthController::class, 'login']);
    });

    // Barber list & detail (publik)
    Route::get('barbers',                       [BarberController::class, 'index']);
    Route::get('barbers/{barber}',              [BarberController::class, 'show']);
    Route::get('barbers/{barber}/calendar',     [BarberController::class, 'calendar']);
    Route::get('barbers/{barber}/slots',        [BarberController::class, 'availableSlots']);

    // Layanan (publik)
    Route::get('services/categories',           [ServiceController::class, 'categories']);
    Route::get('services',                      [ServiceController::class, 'index']);
    Route::get('services/{service}',            [ServiceController::class, 'show']);

    // Produk (publik)
    Route::get('products/categories',           [ProductController::class, 'categories']);
    Route::get('products/featured',             [ProductController::class, 'featured']);
    Route::get('products',                      [ProductController::class, 'index']);
    Route::get('products/{product}',            [ProductController::class, 'show']);

    // Voucher publik
    Route::get('vouchers/active',               [VoucherController::class, 'active']);
    Route::post('vouchers/validate',            [VoucherController::class, 'validate']);

    // ─── Authenticated ────────────────────────────────────────
    Route::middleware('auth:sanctum')->group(function () {

        // Auth
        Route::prefix('auth')->group(function () {
            Route::get('profile',               [AuthController::class, 'profile']);
            Route::post('profile',              [AuthController::class, 'updateProfile']);
            Route::post('change-password',      [AuthController::class, 'changePassword']);
            Route::post('fcm-token',            [AuthController::class, 'updateFcmToken']);
            Route::post('logout',               [AuthController::class, 'logout']);
        });

        // Notifikasi
        Route::prefix('notifications')->group(function () {
            Route::get('/',                     [NotificationController::class, 'index']);
            Route::post('mark-all-read',        [NotificationController::class, 'markAllRead']);
            Route::post('{notification}/read',  [NotificationController::class, 'markRead']);
            Route::delete('{notification}',     [NotificationController::class, 'destroy']);
        });

        // ─── Customer ─────────────────────────────────────────
        Route::middleware('role:customer,admin')->group(function () {
            // Booking
            Route::post('bookings',                      [BookingController::class, 'store']);
            Route::get('bookings/my',                    [BookingController::class, 'myBookings']);
            Route::get('bookings/{booking}',             [BookingController::class, 'show']);
            Route::post('bookings/{booking}/cancel',     [BookingController::class, 'cancel']);
            Route::post('bookings/{booking}/review',     [BookingController::class, 'review']);

            // Order
            Route::post('orders',                        [OrderController::class, 'store']);
            Route::get('orders/my',                      [OrderController::class, 'myOrders']);
            Route::get('orders/{order}',                 [OrderController::class, 'show']);
            Route::post('orders/{order}/cancel',         [OrderController::class, 'cancel']);
            Route::post('orders/{order}/payment-proof',  [OrderController::class, 'uploadPaymentProof']);

            // Dashboard customer
            Route::get('dashboard/customer',             [DashboardController::class, 'customer']);
        });

        // ─── Barber ───────────────────────────────────────────
        Route::middleware('role:barber,admin')->group(function () {
            // Booking management
            Route::get('manage/bookings',                [BookingController::class, 'adminIndex']);
            Route::post('bookings/{booking}/confirm',    [BookingController::class, 'confirm']);
            Route::post('bookings/{booking}/complete',   [BookingController::class, 'complete']);

            // Jadwal & kalender barber (barber mengelola jadwalnya sendiri)
            Route::post('barbers/{barber}/schedule',     [BarberController::class, 'storeSchedule']);
            Route::post('barbers/{barber}/calendar',     [BarberController::class, 'storeCalendar']);

            // Dashboard barber
            Route::get('dashboard/barber',               [DashboardController::class, 'barber']);
        });

        // ─── Admin ────────────────────────────────────────────
        Route::middleware('role:admin')->group(function () {

            // Dashboard
            Route::get('dashboard/admin',                [DashboardController::class, 'admin']);

            // Services management
            Route::post('services',                      [ServiceController::class, 'store']);
            Route::put('services/{service}',             [ServiceController::class, 'update']);
            Route::delete('services/{service}',          [ServiceController::class, 'destroy']);

            // Products management
            Route::post('products',                      [ProductController::class, 'store']);
            Route::put('products/{product}',             [ProductController::class, 'update']);
            Route::delete('products/{product}',          [ProductController::class, 'destroy']);

            // Orders management
            Route::get('manage/orders',                  [OrderController::class, 'adminIndex']);
            Route::patch('orders/{order}/status',        [OrderController::class, 'updateStatus']);

            // Vouchers management
            Route::get('vouchers',                       [VoucherController::class, 'index']);
            Route::post('vouchers',                      [VoucherController::class, 'store']);
            Route::put('vouchers/{voucher}',             [VoucherController::class, 'update']);
            Route::delete('vouchers/{voucher}',          [VoucherController::class, 'destroy']);

            // FCM Broadcast
            Route::post('notifications/broadcast',       [NotificationController::class, 'broadcast']);
        });
    });
});
