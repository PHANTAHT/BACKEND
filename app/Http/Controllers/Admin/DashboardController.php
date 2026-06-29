<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Booking;
use App\Models\Fine;
use App\Models\Loan;
use App\Models\User;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'buku' => Book::count(),
            'anggota' => User::where('role', 'anggota')->count(),
            'dipinjam' => Loan::whereIn('status', ['dipinjam', 'terlambat'])->count(),
            'terlambat' => Loan::where('status', 'terlambat')->count(),
            'booking_aktif' => Booking::where('status', 'reserved')->count(),
            'denda_belum' => (float) Fine::where('status_bayar', 'belum')->sum('total_denda'),
        ];

        $recentLoans = Loan::with(['user', 'items.book'])->latest()->take(8)->get();
        $recentBookings = Booking::with(['user', 'book'])->where('status', 'reserved')->latest()->take(8)->get();

        return response()->json([
            'stats' => $stats,
            'recentLoans' => $recentLoans,
            'recentBookings' => $recentBookings
        ]);
    }
}
