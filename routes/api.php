<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\ServiceController;
use App\Http\Controllers\API\BookingController;
use App\Http\Controllers\API\ReviewController;
use App\Http\Controllers\API\AdminController;
use App\Http\Controllers\API\StripeController;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/

Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']);

Route::get('/services', [ServiceController::class, 'index']);
Route::get('/services/{service}', [ServiceController::class, 'show']);


/*
|--------------------------------------------------------------------------
| Stripe Webhook (NO AUTH REQUIRED)
|--------------------------------------------------------------------------
| ⚠ مهم جداً: Stripe لا يرسل Sanctum Token
*/

Route::post('/stripe/webhook', [StripeController::class, 'webhook']);


/*
|--------------------------------------------------------------------------
| Protected Routes (Sanctum Required)
|--------------------------------------------------------------------------
*/

Route::middleware('auth:sanctum')->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Auth
    |--------------------------------------------------------------------------
    */

    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/user', function (Request $request) {
        return $request->user()->load('roles');
    });


    /*
    |--------------------------------------------------------------------------
    | Stripe (Client Only)
    |--------------------------------------------------------------------------
    */

    Route::middleware('role:client')->group(function () {

        // 🔹 إنشاء Checkout Session
        Route::post('/checkout', [StripeController::class, 'checkout']);

        // 🔹 تأكيد الدفع بعد الرجوع من Stripe
        Route::post('/confirm-payment', [StripeController::class, 'confirmPayment']);
    });


    /*
    |--------------------------------------------------------------------------
    | Provider Routes
    |--------------------------------------------------------------------------
    */

    Route::middleware('role:provider')->group(function () {

        // Services
        Route::post('/services', [ServiceController::class, 'store']);
        Route::put('/services/{service}', [ServiceController::class, 'update']);
        Route::delete('/services/{service}', [ServiceController::class, 'destroy']);

        // Bookings
        Route::get('/provider/bookings', [BookingController::class, 'providerBookings']);
        Route::put('/bookings/{id}/status', [BookingController::class, 'updateStatus']);

        Route::get('/provider/earnings', [BookingController::class, 'providerEarnings']);
    });


    /*
    |--------------------------------------------------------------------------
    | Client Routes
    |--------------------------------------------------------------------------
    */

    Route::middleware('role:client')->group(function () {

        Route::post('/bookings', [BookingController::class, 'store']);
        Route::get('/my-bookings', [BookingController::class, 'index']);
        Route::post('/reviews', [ReviewController::class, 'store']);
    });


    /*
    |--------------------------------------------------------------------------
    | Shared Routes (All Authenticated Users)
    |--------------------------------------------------------------------------
    */

    Route::get('/bookings/{booking}', [BookingController::class, 'show']);
    Route::put('/bookings/{booking}', [BookingController::class, 'update']);


    /*
    |--------------------------------------------------------------------------
    | Admin Routes
    |--------------------------------------------------------------------------
    */

    Route::middleware('role:admin')->prefix('admin')->group(function () {

        // 📊 Dashboard
        Route::get('/stats', [AdminController::class, 'stats']);

        // 👥 Users
        Route::get('/users', [AdminController::class, 'users']);
        Route::delete('/users/{id}', [AdminController::class, 'destroy']);
        Route::put('/users/{id}/role', [AdminController::class, 'updateRole']);

        // 📦 Services
        Route::get('/services', [AdminController::class, 'services']);
        Route::delete('/services/{id}', [AdminController::class, 'destroyService']);

        // 📅 Bookings
        Route::get('/bookings', [AdminController::class, 'bookings']);
        Route::delete('/bookings/{id}', [AdminController::class, 'destroyBooking']);
        Route::put('/bookings/{id}/status', [AdminController::class, 'updateBookingStatus']);
    });

});