<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\Member\BookController as MemberBookController;
use App\Http\Controllers\Member\BookingController;
use App\Http\Controllers\Member\HomeController;
use App\Http\Controllers\Member\LoanController as MemberLoanController;
use App\Http\Controllers\Admin\BookController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\LoanController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\OtpController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Member\PaymentController;
use Illuminate\Http\Request;

// ---------------- Public ----------------
Route::get('/landing', [LandingController::class, 'index']);
Route::get('/books', [MemberBookController::class, 'index']);
Route::get('/books/{book}', [MemberBookController::class, 'show']);
Route::post('/payment/webhook', [PaymentController::class, 'webhook']);

// ---------------- Auth ----------------
Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']);
Route::post('/verify-otp', [OtpController::class, 'verify']);
Route::post('/verify-otp/resend', [OtpController::class, 'resend']);
Route::get('/pending-user/{id}', [OtpController::class, 'getPendingUser']);
Route::post('/forgot-password', [PasswordResetController::class, 'sendOtp']);
Route::post('/reset-password/otp', [PasswordResetController::class, 'verifyOtp']);
Route::post('/reset-password/otp/resend', [PasswordResetController::class, 'resendOtp']);
Route::post('/reset-password', [PasswordResetController::class, 'reset']);

// OAuth Google login (redirect/callback handling)
Route::get('/auth/google', [GoogleController::class, 'redirect']);
Route::get('/auth/google/callback', [GoogleController::class, 'callback']);

// ---------------- Protected (Authenticated) ----------------
Route::middleware(['auth:sanctum', 'active'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', fn (Request $request) => $request->user());

    // Member
    Route::prefix('member')->group(function () {
        Route::get('/home', [HomeController::class, 'index']);
        Route::get('/books', [MemberBookController::class, 'index']);
        Route::get('/books/{book}', [MemberBookController::class, 'show']);
        Route::post('/books/{book}/booking', [BookingController::class, 'store']);
        Route::get('/bookings', [BookingController::class, 'index']);
        Route::patch('/bookings/{booking}/cancel', [BookingController::class, 'cancel']);
        Route::put('/bookings/{booking}', [BookingController::class, 'update']);
        Route::get('/loans', [MemberLoanController::class, 'index']);
        Route::get('/booking/{booking}/pay', [BookingController::class, 'pay']);
    });

    // Admin
    Route::middleware('role:admin')->prefix('admin')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index']);
        Route::get('/books/lookup', [BookController::class, 'lookupIsbn']);
        
        // CRUD APIs
        Route::get('/books', [BookController::class, 'index']);
        Route::post('/books', [BookController::class, 'store']);
        Route::put('/books/{book}', [BookController::class, 'update']);
        Route::delete('/books/{book}', [BookController::class, 'destroy']);
        
        Route::get('/categories', [CategoryController::class, 'index']);
        Route::post('/categories', [CategoryController::class, 'store']);
        Route::put('/categories/{category}', [CategoryController::class, 'update']);
        Route::delete('/categories/{category}', [CategoryController::class, 'destroy']);
        
        Route::get('/users', [UserController::class, 'index']);
        Route::get('/users/{user}', [UserController::class, 'show']);
        Route::post('/users', [UserController::class, 'store']);
        Route::put('/users/{user}', [UserController::class, 'update']);
        Route::delete('/users/{user}', [UserController::class, 'destroy']);

        Route::get('/loans', [LoanController::class, 'index']);
        Route::get('/loans/history', [LoanController::class, 'history']);
        Route::post('/loans/confirm', [LoanController::class, 'confirmFromBooking']);
        Route::patch('/loans/{loan}/return', [LoanController::class, 'confirmReturn']);
        Route::patch('/fines/{fine}/pay', [LoanController::class, 'payFine']);
        Route::patch('/bookings/{booking}/reject', [LoanController::class, 'rejectBooking']);
    });
});
