<?php

use App\Http\Controllers\Admin\OrganizerApprovalController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ConcertController;
use App\Http\Controllers\ConcertDetailController;
use App\Http\Controllers\Organizer\CategoryController;
use App\Http\Controllers\PaymentWebhookController;
use App\Http\Controllers\Organizer\ConcertController as OrganizerConcertController;
use App\Http\Controllers\Organizer\RegistrationController;
use App\Http\Controllers\Organizer\SeatController;
use App\Http\Controllers\Organizer\SettingController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\Gate\RedeemController;
use App\Http\Controllers\Organizer\StaffController;
use App\Http\Controllers\Organizer\OrderController;
use App\Http\Controllers\Organizer\SummaryController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ConcertController::class, 'index']);
Route::get('/concerts/{slug}', ConcertDetailController::class)->name('concerts.show');

Route::post('/webhooks/midtrans', PaymentWebhookController::class);

Route::middleware('guest')->group(function () {
    Route::inertia('/register', 'auth/Register')->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:6,1');
    Route::inertia('/login', 'auth/Login')->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::inertia('/forgot-password', 'auth/ForgotPassword')->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->middleware('throttle:6,1')->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:6,1')->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::get('/email/verify', [AuthController::class, 'verifyNotice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [AuthController::class, 'verify'])->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('/email/verification-notification', [AuthController::class, 'resendVerification'])->middleware('throttle:6,1')->name('verification.send');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/concerts/{slug}/tickets', [CheckoutController::class, 'select']);
    Route::post('/concerts/{slug}/tickets', [CheckoutController::class, 'store'])->middleware('throttle:10,1');
    Route::get('/orders/{order:code}', [CheckoutController::class, 'show'])->name('orders.show');
    Route::delete('/orders/{order:code}', [CheckoutController::class, 'destroy']);
    Route::post('/orders/{order:code}/pay', [CheckoutController::class, 'pay'])->middleware('throttle:10,1');
    Route::post('/orders/{order:code}/check', [CheckoutController::class, 'check'])->middleware('throttle:6,1');
    Route::get('/orders/{order:code}/qr', [CheckoutController::class, 'qr']);

    Route::get('/tickets', TicketController::class);

    Route::get('/gate', [RedeemController::class, 'index']);
    Route::get('/gate/concerts/{concert}', [RedeemController::class, 'show']);
    Route::post('/gate/concerts/{concert}/redeem', [RedeemController::class, 'store'])->middleware('throttle:120,1');

    Route::get('/organizer/summary', [SummaryController::class, 'index']);
    Route::get('/organizer/summary/export', [SummaryController::class, 'export']);
    Route::get('/organizer/orders', [OrderController::class, 'index']);
    Route::get('/organizer/orders/{order:code}', [OrderController::class, 'show']);
    Route::post('/organizer/orders/{order:code}/refund', [OrderController::class, 'refund']);

    Route::get('/organizer/staff', [StaffController::class, 'index']);
    Route::post('/organizer/staff', [StaffController::class, 'store'])->middleware('throttle:10,1');
    Route::put('/organizer/staff/{user}', [StaffController::class, 'update']);
    Route::delete('/organizer/staff/{user}', [StaffController::class, 'destroy']);

    Route::get('/organizer', [RegistrationController::class, 'show'])->name('organizer.show');
    Route::get('/organizer/register', [RegistrationController::class, 'create'])->name('organizer.register');
    Route::post('/organizer/register', [RegistrationController::class, 'store'])->middleware('throttle:6,1');
    Route::get('/organizer/settings', [SettingController::class, 'edit']);
    Route::put('/organizer/settings', [SettingController::class, 'update']);

    Route::resource('organizer/concerts', OrganizerConcertController::class)->except('show')->names('organizer.concerts');
    Route::post('/organizer/concerts/{concert}/publish', [OrganizerConcertController::class, 'publish']);
    Route::post('/organizer/concerts/{concert}/cancel', [OrganizerConcertController::class, 'cancel']);
    Route::scopeBindings()->group(function () {
        Route::post('/organizer/concerts/{concert}/categories', [CategoryController::class, 'store']);
        Route::put('/organizer/concerts/{concert}/categories/{category}', [CategoryController::class, 'update']);
        Route::delete('/organizer/concerts/{concert}/categories/{category}', [CategoryController::class, 'destroy']);
        Route::get('/organizer/concerts/{concert}/categories/{category}/seats', [SeatController::class, 'index']);
        Route::post('/organizer/concerts/{concert}/categories/{category}/seats', [SeatController::class, 'update']);
    });

    Route::middleware('can:super-admin')->prefix('admin')->group(function () {
        Route::get('/organizers', [OrganizerApprovalController::class, 'index']);
        Route::post('/organizers/{organizer}/approve', [OrganizerApprovalController::class, 'approve']);
        Route::post('/organizers/{organizer}/disable', [OrganizerApprovalController::class, 'disable']);
    });
});
