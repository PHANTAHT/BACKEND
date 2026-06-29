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

    public function store(Request $request, $bookId)
    {
        $book = Book::findOrFail($bookId);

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
            return response()->json([
                'errors' => ['tanggal_kembali' => ["Maksimal lama pinjam {$maks} hari."]]
            ], 422);
        }

        if ($book->availableStock() < 1) {
            return response()->json(['message' => 'Stok buku tidak tersedia untuk dibooking.'], 400);
        }

        // Cek booking aktif (reserved atau pending_payment)
        $sudahBooking = Auth::user()->bookings()
            ->where('book_id', $book->id)
            ->whereIn('status', ['reserved', 'pending_payment'])
            ->first();

        // Idempotent: kalau sudah ada pending_payment, return info agar frontend bisa mengarahkan ke halaman bayar
        if ($sudahBooking) {
            if ($sudahBooking->status === 'pending_payment') {
                return response()->json([
                    'status' => 'pending_payment',
                    'booking' => $sudahBooking,
                    'message' => 'Kamu memiliki booking yang belum dibayar.'
                ]);
            }
            return response()->json(['message' => 'Kamu sudah punya booking aktif untuk buku ini.'], 400);
        }

        $booking = Booking::create([
            'kode_booking'            => 'BK-' . strtoupper(Str::random(6)),
            'midtrans_order_id'       => 'ORDER-' . strtoupper(Str::random(10)),
            'user_id'                 => Auth::id(),
            'book_id'                 => $book->id,
            'tanggal_booking'         => $pinjam,
            'tanggal_rencana_kembali' => $kembali,
            'tanggal_expired'         => $kembali->copy()->subDays(1), // H-1 before return date
            'status'                  => 'pending_payment',
            'payment_status'          => 'unpaid',
        ]);
        $booking->update(['snap_token' => null]);

        return response()->json([
            'status' => 'created',
            'booking' => $booking,
            'message' => 'Booking berhasil dibuat.'
        ]);
    }

    public function pay($bookingId)
    {
        $booking = Booking::findOrFail($bookingId);
        
        abort_unless($booking->user_id === Auth::id(), 403);

        // Check payment status from Midtrans if currently unpaid in our DB
        if ($booking->payment_status === 'unpaid') {
            $midtransStatus = $this->midtrans->checkStatus($booking);
            if ($midtransStatus === 'paid') {
                $booking->update([
                    'payment_status' => 'paid',
                    'status'         => 'reserved',
                ]);
                $booking->load('book', 'user');
                try {
                    \Illuminate\Support\Facades\Mail::to($booking->user->email)->send(new \App\Mail\BookingConfirmedMail($booking));
                } catch (\Exception $mailEx) {
                    \Illuminate\Support\Facades\Log::error('Mail sending failed in pay checkStatus: ' . $mailEx->getMessage());
                }
            } elseif (in_array($midtransStatus, ['failed', 'expired'])) {
                $booking->update([
                    'payment_status' => $midtransStatus,
                    'status'         => 'cancelled',
                ]);
            }
        }

        // Only generate snap token if it is still unpaid
        $snapToken = null;
        if ($booking->payment_status === 'unpaid') {
            try {
                $snapToken = $this->midtrans->getSnapToken($booking);
            } catch (\Exception $e) {
                return response()->json(['message' => 'Gagal terhubung dengan layanan pembayaran: ' . $e->getMessage()], 500);
            }
        }

        $booking->load('book', 'user');

        $pinjam    = $booking->tanggal_booking;
        $kembali   = $booking->tanggal_rencana_kembali;
        $durasi    = max(1, $pinjam->diffInDays($kembali));
        $biayaSewa = $durasi * (int) config('perpustakaan.harga_sewa_per_hari');
        $deposit   = (int) config('perpustakaan.deposit_per_buku');
        $total     = $biayaSewa + $deposit;

        return response()->json([
            'booking' => $booking,
            'snapToken' => $snapToken,
            'biayaSewa' => $biayaSewa,
            'deposit' => $deposit,
            'total' => $total
        ]);
    }

    public function index()
    {
        // Auto-expire bookings that have passed their 30-minute payment window
        Booking::where('status', 'pending_payment')
            ->where('created_at', '<', now()->subMinutes(30))
            ->update([
                'status' => 'expired',
                'payment_status' => 'expired'
            ]);

        // Auto-expire bookings that have passed their pickup deadline (tanggal_expired)
        Booking::where('status', 'reserved')
            ->where('tanggal_expired', '<', now()->startOfDay())
            ->update(['status' => 'expired']);

        $bookings = Auth::user()->bookings()
            ->with('book')
            ->latest()
            ->get();

        return response()->json([
            'bookings' => $bookings
        ]);
    }

    public function cancel($bookingId)
    {
        $booking = Booking::findOrFail($bookingId);
        
        abort_unless($booking->user_id === Auth::id(), 403);

        if (in_array($booking->status, ['reserved', 'pending_payment'])) {
            $booking->update(['status' => 'cancelled']);
            return response()->json(['message' => 'Booking berhasil dibatalkan.']);
        }

        return response()->json(['message' => 'Booking ini tidak bisa dibatalkan.'], 400);
    }

    public function update(Request $request, $bookingId)
    {
        $booking = Booking::findOrFail($bookingId);
        
        abort_unless($booking->user_id === Auth::id(), 403);
        
        if ($booking->status !== 'pending_payment') {
            return response()->json(['message' => 'Booking yang sudah aktif (dibayar), selesai, atau batal tidak dapat diubah.'], 400);
        }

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
            return response()->json([
                'errors' => ['tanggal_kembali' => ["Maksimal lama pinjam {$maks} hari."]]
            ], 422);
        }

        $booking->update([
            'tanggal_booking' => $pinjam,
            'tanggal_rencana_kembali' => $kembali,
            'tanggal_expired' => $kembali->copy()->subDays(1), // H-1 before return date
            'snap_token' => null, // Reset token so it recalculates on next pay request
        ]);

        return response()->json([
            'booking' => $booking,
            'message' => 'Booking berhasil diperbarui.'
        ]);
    }
}