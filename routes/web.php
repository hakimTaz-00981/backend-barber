<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\BarberController;
use App\Http\Controllers\Admin\BookingController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ServiceController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VoucherController;
use Illuminate\Support\Facades\Route;

// ─── Root redirect ────────────────────────────────────────────
Route::get('/', fn() => redirect()->route('admin.dashboard'));

// ─── Auth ─────────────────────────────────────────────────────
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('login',         [AuthController::class, 'showLogin'])->name('login');
    Route::post('login',        [AuthController::class, 'login']);
    Route::post('logout',       [AuthController::class, 'logout'])->name('logout');

    // ─── Protected ────────────────────────────────────────────
    Route::middleware('admin')->group(function () {

        // Dashboard
        Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // Bookings
        Route::prefix('bookings')->name('bookings.')->group(function () {
            Route::get('/',                         [BookingController::class, 'index'])->name('index');
            Route::get('/{booking}',                [BookingController::class, 'show'])->name('show');
            Route::post('/{booking}/confirm',       [BookingController::class, 'confirm'])->name('confirm');
            Route::post('/{booking}/complete',      [BookingController::class, 'complete'])->name('complete');
            Route::post('/{booking}/cancel',        [BookingController::class, 'cancel'])->name('cancel');
            Route::post('/{booking}/no-show',       [BookingController::class, 'markNoShow'])->name('no-show');
        });

        // Products
        Route::prefix('products')->name('products.')->group(function () {
            Route::get('/',                     [ProductController::class, 'index'])->name('index');
            Route::get('/create',               [ProductController::class, 'create'])->name('create');
            Route::post('/',                    [ProductController::class, 'store'])->name('store');
            Route::get('/{product}/edit',       [ProductController::class, 'edit'])->name('edit');
            Route::put('/{product}',            [ProductController::class, 'update'])->name('update');
            Route::delete('/{product}',         [ProductController::class, 'destroy'])->name('destroy');
            Route::post('/{product}/add-stock', [ProductController::class, 'addStock'])->name('add-stock');
        });

        // Orders
        Route::prefix('orders')->name('orders.')->group(function () {
            Route::get('/',                         [OrderController::class, 'index'])->name('index');
            Route::get('/{order}',                  [OrderController::class, 'show'])->name('show');
            Route::post('/{order}/status',          [OrderController::class, 'updateStatus'])->name('status');
            Route::post('/{order}/confirm-payment', [OrderController::class, 'confirmPayment'])->name('confirm-payment');
        });

        // Services
        Route::prefix('services')->name('services.')->group(function () {
            Route::get('/',                 [ServiceController::class, 'index'])->name('index');
            Route::get('/create',           [ServiceController::class, 'create'])->name('create');
            Route::post('/',                [ServiceController::class, 'store'])->name('store');
            Route::get('/{service}/edit',   [ServiceController::class, 'edit'])->name('edit');
            Route::put('/{service}',        [ServiceController::class, 'update'])->name('update');
            Route::delete('/{service}',     [ServiceController::class, 'destroy'])->name('destroy');
        });

        // Users
        Route::prefix('users')->name('users.')->group(function () {
            Route::get('/',                         [UserController::class, 'index'])->name('index');
            Route::get('/create-barber',            [UserController::class, 'createBarber'])->name('create-barber');
            Route::post('/create-barber',           [UserController::class, 'storeBarber'])->name('store-barber');
            Route::get('/{user}',                   [UserController::class, 'show'])->name('show');
            Route::post('/{user}/toggle-active',    [UserController::class, 'toggleActive'])->name('toggle-active');
        });

        // Barber Schedules & Calendar
        Route::prefix('barbers')->name('barbers.')->group(function () {
            Route::get('/{barber}/schedule',                [BarberController::class, 'schedule'])->name('schedule');
            Route::post('/{barber}/schedule',               [BarberController::class, 'saveSchedule'])->name('save-schedule');
            Route::get('/{barber}/calendar',                [BarberController::class, 'calendar'])->name('calendar');
            Route::post('/{barber}/calendar',               [BarberController::class, 'saveCalendar'])->name('save-calendar');
            Route::post('/{barber}/slots/generate',         [BarberController::class, 'generateSlots'])->name('generate-slots');
        });

        // Vouchers
        Route::prefix('vouchers')->name('vouchers.')->group(function () {
            Route::get('/',                 [VoucherController::class, 'index'])->name('index');
            Route::get('/create',           [VoucherController::class, 'create'])->name('create');
            Route::post('/',                [VoucherController::class, 'store'])->name('store');
            Route::get('/{voucher}/edit',   [VoucherController::class, 'edit'])->name('edit');
            Route::put('/{voucher}',        [VoucherController::class, 'update'])->name('update');
            Route::delete('/{voucher}',     [VoucherController::class, 'destroy'])->name('destroy');
        });

        // Notifications
        Route::prefix('notifications')->name('notifications.')->group(function () {
            Route::get('/',         [NotificationController::class, 'index'])->name('index');
            Route::post('/broadcast',[NotificationController::class, 'broadcast'])->name('broadcast');
        });
    });
});
