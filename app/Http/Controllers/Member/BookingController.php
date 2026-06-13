<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class BookingController extends Controller
{
    public function store(Request $request, Book $book)
    {
        $request->validate([
            'tanggal_booking' => ['required', 'date', 'after_or_equal:today'],
        ]);

        if ($book->availableStock() < 1) {
            return back()->with('error', 'Stok buku tidak tersedia untuk dibooking.');
        }

        $sudahBooking = Auth::user()->bookings()
            ->where('book_id', $book->id)
            ->where('status', 'reserved')
            ->exists();

        if ($sudahBooking) {
            return back()->with('error', 'Kamu sudah punya booking aktif untuk buku ini.');
        }

        $booking = Booking::create([
            'kode_booking' => 'BK-' . strtoupper(Str::random(6)),
            'user_id' => Auth::id(),
            'book_id' => $book->id,
            'tanggal_booking' => $request->date('tanggal_booking'),
            'tanggal_expired' => now()->addDays(config('perpustakaan.masa_booking')),
            'status' => 'reserved',
        ]);

        return redirect()->route('member.bookings')
            ->with('status', "Booking berhasil! Kode booking kamu: {$booking->kode_booking}. Tunjukkan kode ini ke admin saat mengambil buku.");
    }

    public function index()
    {
        $bookings = Auth::user()->bookings()
            ->with('book')
            ->latest()
            ->get();

        return view('member.bookings', compact('bookings'));
    }

    public function cancel(Booking $booking)
    {
        abort_unless($booking->user_id === Auth::id(), 403);

        if ($booking->status === 'reserved') {
            $booking->update(['status' => 'cancelled']);
            return back()->with('status', 'Booking dibatalkan.');
        }

        return back()->with('error', 'Booking ini tidak bisa dibatalkan.');
    }
}
