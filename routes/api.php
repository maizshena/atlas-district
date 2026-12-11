<?php

use App\Http\Controllers\Api\V1\ArtistController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\EventController;
use App\Http\Controllers\Api\V1\EventNoticeController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\TicketCategoryController;
use App\Http\Controllers\Api\V1\TicketController;
use App\Http\Controllers\Api\V1\VenueController;
use Illuminate\Support\Facades\Route;

// routes/api.php mobile and organizer api endpoints

Route::get('venues', [VenueController::class, 'index'])->middleware('throttle:api-read')->name('api.venues.index');
Route::get('venues/{venue}', [VenueController::class, 'show'])->middleware('throttle:api-read')->whereNumber('venue')->name('api.venues.show');
Route::get('artists', [ArtistController::class, 'index'])->middleware('throttle:api-read')->name('api.artists.index');
Route::get('artists/{artist}', [ArtistController::class, 'show'])->middleware('throttle:api-read')->whereNumber('artist')->name('api.artists.show');
Route::get('events', [EventController::class, 'index'])->middleware('throttle:api-read')->name('api.events.index');
Route::get('events/{slug}', [EventController::class, 'show'])->middleware('throttle:api-read')->name('api.events.show');
Route::get('ticket-categories', [TicketCategoryController::class, 'index'])->middleware('throttle:api-read')->name('api.ticket-categories.index');
Route::get('ticket-categories/{ticketCategory}', [TicketCategoryController::class, 'show'])->middleware('throttle:api-read')->whereNumber('ticketCategory')->name('api.ticket-categories.show');

Route::post('auth/register', [AuthController::class, 'register'])->middleware('throttle:otp-send')->name('api.auth.register');
Route::post('auth/verify-otp', [AuthController::class, 'verifyOtp'])->middleware('throttle:otp-verify')->name('api.auth.verify');
Route::post('auth/resend-otp', [AuthController::class, 'resendOtp'])->middleware('throttle:otp-send')->name('api.auth.resend');
Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('api.auth.login');

Route::post('tickets/validate', [TicketController::class, 'validate'])->middleware(['auth:sanctum', 'verified', 'organizer', 'throttle:gate-scan'])->name('api.tickets.validate');

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('auth/me', [AuthController::class, 'me'])->middleware('throttle:api-read')->name('api.auth.me');
    Route::post('auth/logout', [AuthController::class, 'logout'])->middleware('throttle:api-write')->name('api.auth.logout');

    Route::middleware('verified')->group(function (): void {
        Route::get('orders', [OrderController::class, 'index'])->middleware('throttle:api-read')->name('api.orders.index');
        Route::post('orders', [OrderController::class, 'store'])->middleware('throttle:orders')->name('api.orders.store');
        Route::get('orders/{order}', [OrderController::class, 'show'])->middleware('throttle:api-read')->whereNumber('order')->name('api.orders.show');
        Route::post('orders/{order}/pay', [OrderController::class, 'pay'])->middleware('throttle:payments')->whereNumber('order')->name('api.orders.pay');
        Route::patch('orders/{order}/cancel', [OrderController::class, 'cancel'])->middleware('throttle:orders')->whereNumber('order')->name('api.orders.cancel');
        Route::get('tickets', [TicketController::class, 'index'])->middleware('throttle:api-read')->name('api.tickets.index');

        Route::middleware('organizer')->prefix('organizer')->name('api.organizer.')->group(function (): void {
            Route::get('events', [EventController::class, 'organizerIndex'])->middleware('throttle:api-read')->name('events.index');
            Route::get('orders', [OrderController::class, 'organizerIndex'])->middleware('throttle:api-read')->name('orders.index');
            Route::get('events/{event}/notices', [EventNoticeController::class, 'index'])->middleware('throttle:api-read')->name('events.notices.index');
            Route::post('events/{event}/notices', [EventNoticeController::class, 'store'])->middleware('throttle:20,1')->name('events.notices.store');
        });

        Route::middleware('admin')->group(function (): void {
            Route::post('venues', [VenueController::class, 'store'])->middleware('throttle:api-write')->name('venues.store');
            Route::patch('venues/{venue}', [VenueController::class, 'update'])->middleware('throttle:api-write')->whereNumber('venue')->name('venues.update');
            Route::delete('venues/{venue}', [VenueController::class, 'destroy'])->middleware('throttle:api-write')->whereNumber('venue')->name('venues.destroy');
            Route::post('artists', [ArtistController::class, 'store'])->middleware('throttle:api-write')->name('artists.store');
            Route::patch('artists/{artist}', [ArtistController::class, 'update'])->middleware('throttle:api-write')->whereNumber('artist')->name('artists.update');
            Route::delete('artists/{artist}', [ArtistController::class, 'destroy'])->middleware('throttle:api-write')->whereNumber('artist')->name('artists.destroy');
            Route::post('events', [EventController::class, 'store'])->middleware('throttle:api-write')->name('events.store');
            Route::get('admin/events/{event}', [EventController::class, 'showById'])->middleware('throttle:api-read')->whereNumber('event')->name('events.show-admin');
            Route::patch('events/{event}', [EventController::class, 'update'])->middleware('throttle:api-write')->whereNumber('event')->name('events.update');
            Route::delete('events/{event}', [EventController::class, 'destroy'])->middleware('throttle:api-write')->whereNumber('event')->name('events.destroy');
            Route::post('ticket-categories', [TicketCategoryController::class, 'store'])->middleware('throttle:api-write')->name('ticket-categories.store');
            Route::patch('ticket-categories/{ticketCategory}', [TicketCategoryController::class, 'update'])->middleware('throttle:api-write')->whereNumber('ticketCategory')->name('ticket-categories.update');
            Route::delete('ticket-categories/{ticketCategory}', [TicketCategoryController::class, 'destroy'])->middleware('throttle:api-write')->whereNumber('ticketCategory')->name('ticket-categories.destroy');
        });
    });
});
