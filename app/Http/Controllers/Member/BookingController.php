<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Booking;
use App\Services\MidtransService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class BookingController extends Controller
{
    public function __construct(private MidtransService $midtrans) {}

    public function store(Request $request, Book $book)
    {
        $request->validate([
            'tanggal_booking' => ['required', 'date', 'after_or_equal:today'],
            'tanggal_kembali' => ['required', 'date', 'after:tanggal_booking'],
        ], [
            'tanggal_kembali.after' => 'Tanggal pengembalian harus setelah tanggal pengambilan.',
        ]);

        $pinjam  = $request->date('tanggal_booking');
        $kembali = $request->date('tanggal_kembali');
        $maks    = (int) config('perpustakaan.maks_hari_pinjam');

        if ($pinjam->diffInDays($kembali) > $maks) {
            return back()->withErrors(['tanggal_kembali' => "Maksimal lama pinjam {$maks} hari."])->withInput();
        }

        if ($book->availableStock() < 1) {
            return back()->with('error', 'Stok buku tidak tersedia untuk dibooking.');
        }

        // Cek booking aktif (reserved atau pending_payment)
        $sudahBooking = Auth::user()->bookings()
            ->where('book_id', $book->id)
            ->whereIn('status', ['reserved', 'pending_payment'])
            ->first();

        // Idempotent: kalau sudah ada pending_payment, arahkan ke halaman bayar lagi
        if ($sudahBooking) {
            if ($sudahBooking->status === 'pending_payment') {
                return redirect()->route('member.booking.pay', $sudahBooking);
            }
            return back()->with('error', 'Kamu sudah punya booking aktif untuk buku ini.');
        }

        $booking = Booking::create([
            'kode_booking'            => 'BK-' . strtoupper(Str::random(6)),
            'midtrans_order_id'       => 'ORDER-' . strtoupper(Str::random(10)),
            'user_id'                 => Auth::id(),
            'book_id'                 => $book->id,
            'tanggal_booking'         => $pinjam,
            'tanggal_rencana_kembali' => $kembali,
            'tanggal_expired'         => now()->addDays(config('perpustakaan.masa_booking')),
            'status'                  => 'pending_payment',
            'payment_status'          => 'unpaid',
        ]);
        $booking->update(['snap_token' => null]);

        return redirect()->route('member.booking.pay', $booking);
    }

    public function pay(Booking $booking)
    {
        abort_unless($booking->user_id === Auth::id(), 403);
        abort_unless($booking->payment_status === 'unpaid', 403);

        $booking->load('book', 'user');
        $snapToken = $this->midtrans->getSnapToken($booking);

        $pinjam    = $booking->tanggal_booking;
        $kembali   = $booking->tanggal_rencana_kembali;
        $durasi    = max(1, $pinjam->diffInDays($kembali));
        $biayaSewa = $durasi * (int) config('perpustakaan.harga_sewa_per_hari');
        $deposit   = (int) config('perpustakaan.deposit_per_buku');
        $total     = $biayaSewa + $deposit;

        return view('member.payment', compact('booking', 'snapToken', 'biayaSewa', 'deposit', 'total'));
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

        if (in_array($booking->status, ['reserved', 'pending_payment'])) {
            $booking->update(['status' => 'cancelled']);
            return back()->with('status', 'Booking dibatalkan.');
        }

        return back()->with('error', 'Booking ini tidak bisa dibatalkan.');
    }
}