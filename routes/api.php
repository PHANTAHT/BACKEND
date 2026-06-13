<?php

use App\Http\Controllers\Api\BookApiController;
use App\Http\Controllers\Api\LoanApiController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
 * Internal REST API untuk konsumsi aplikasi mobile di masa depan.
 * Endpoint katalog buku bersifat publik (read-only).
 * Endpoint peminjaman butuh autentikasi token (Sanctum).
 */

// /api/books
Route::get('/books', [BookApiController::class, 'index']);
Route::get('/books/{book}', [BookApiController::class, 'show']);

// /api/loans (perlu token Sanctum)
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/loans', [LoanApiController::class, 'index']);
    Route::get('/loans/{loan}', [LoanApiController::class, 'show']);
    Route::get('/user', fn (Request $request) => $request->user());
});
