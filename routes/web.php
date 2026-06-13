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

// ---------------- Public ----------------
Route::get('/', [LandingController::class, 'index'])->name('landing');

// ---------------- Auth ----------------
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);

    // Login dengan Google (placeholder)
    Route::get('/auth/google', [GoogleController::class, 'redirect'])->name('google.redirect');
    Route::get('/auth/google/callback', [GoogleController::class, 'callback'])->name('google.callback');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// ---------------- Member (anggota) ----------------
Route::middleware(['auth', 'role:anggota'])->prefix('member')->name('member.')->group(function () {
    Route::get('/', [HomeController::class, 'index'])->name('home');
    Route::get('/books', [MemberBookController::class, 'index'])->name('books');
    Route::get('/books/{book}', [MemberBookController::class, 'show'])->name('books.show');
    Route::post('/books/{book}/booking', [BookingController::class, 'store'])->name('booking.store');
    Route::get('/bookings', [BookingController::class, 'index'])->name('bookings');
    Route::patch('/bookings/{booking}/cancel', [BookingController::class, 'cancel'])->name('booking.cancel');
    Route::get('/loans', [MemberLoanController::class, 'index'])->name('loans');
});

// ---------------- Admin ----------------
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Buku
    Route::get('/books/lookup', [BookController::class, 'lookupIsbn'])->name('books.lookup');
    Route::resource('books', BookController::class)->except('show');

    // Kategori
    Route::resource('categories', CategoryController::class)->only(['index', 'store', 'update', 'destroy']);

    // Anggota
    Route::resource('users', UserController::class)->except('show');

    // Transaksi peminjaman & denda
    Route::get('/loans', [LoanController::class, 'index'])->name('loans.index');
    Route::get('/loans/history', [LoanController::class, 'history'])->name('loans.history');
    Route::post('/loans/confirm', [LoanController::class, 'confirmFromBooking'])->name('loans.confirm');
    Route::patch('/loans/{loan}/return', [LoanController::class, 'confirmReturn'])->name('loans.return');
    Route::patch('/fines/{fine}/pay', [LoanController::class, 'payFine'])->name('fines.pay');
    Route::patch('/bookings/{booking}/reject', [LoanController::class, 'rejectBooking'])->name('bookings.reject');
});
