<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Book;
use Illuminate\Support\Facades\Auth;

class HomeController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        $activeLoans = $user->loans()
            ->whereIn('status', ['dipinjam', 'terlambat'])
            ->with('items.book')
            ->latest()
            ->get();

        $nextDue = $activeLoans
            ->whereNotNull('tanggal_tenggat')
            ->sortBy('tanggal_tenggat')
            ->first();

        $outstandingFines = $user->loans()
            ->whereHas('fine', fn ($q) => $q->where('status_bayar', 'belum'))
            ->with('fine')
            ->get()
            ->sum(fn ($loan) => (float) ($loan->fine->total_denda ?? 0));

        $history = $user->loans()
            ->with('items.book')
            ->latest()
            ->take(6)
            ->get();

        $popularBooks = Book::query()
            ->withCount('loanItems')
            ->orderByDesc('loan_items_count')
            ->take(10)
            ->get();
        if ($popularBooks->isEmpty()) {
            $popularBooks = Book::latest()->take(10)->get();
        }

        return response()->json([
            'activeLoans' => $activeLoans,
            'nextDue' => $nextDue,
            'outstandingFines' => $outstandingFines,
            'history' => $history,
            'popularBooks' => $popularBooks
        ]);
    }
}
