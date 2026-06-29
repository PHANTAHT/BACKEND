<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Fine;
use App\Models\Loan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LoanController extends Controller
{
    public function index()
    {
        $this->refreshOverdue();

        $openLoans = Loan::with(['user', 'items.book', 'fine'])
            ->whereIn('status', ['dipinjam', 'terlambat'])
            ->latest()
            ->get();

        $reservedBookings = Booking::with(['user', 'book'])
            ->where('status', 'reserved')
            ->latest()
            ->get();

        return response()->json([
            'openLoans' => $openLoans,
            'reservedBookings' => $reservedBookings
        ]);
    }

    public function history()
    {
        $loans = Loan::with(['user', 'items.book', 'fine'])->latest()->paginate(20);
        return response()->json([
            'loans' => $loans
        ]);
    }

    public function confirmFromBooking(Request $request)
    {
        $request->validate(['kode_booking' => ['required', 'string']]);

        $booking = Booking::with('book', 'user')
            ->where('kode_booking', $request->string('kode_booking'))
            ->where('status', 'reserved')
            ->first();

        if (! $booking) {
            return response()->json(['message' => 'Kode booking tidak valid atau sudah diproses.'], 400);
        }

        if ($booking->book->stok < 1) {
            return response()->json(['message' => 'Stok buku habis.'], 400);
        }

        DB::transaction(function () use ($booking) {
            $jumlah = 1;

            $pinjam  = $booking->tanggal_booking ?? now();
            $kembali = $booking->tanggal_rencana_kembali
                ?? $pinjam->copy()->addDays((int) config('perpustakaan.durasi_pinjam'));

            $durasi = max(1, $pinjam->diffInDays($kembali));

            $biayaSewa = $jumlah * $durasi * (int) config('perpustakaan.harga_sewa_per_hari');
            $deposit   = $jumlah * (int) config('perpustakaan.deposit_per_buku');

            $loan = Loan::create([
                'user_id' => $booking->user_id,
                'tanggal_pinjam' => $pinjam,
                'tanggal_tenggat' => $kembali,
                'status' => 'dipinjam',
                'biaya_sewa' => $biayaSewa,
                'deposit' => $deposit,
            ]);

            $loan->items()->create(['book_id' => $booking->book_id, 'jumlah' => 1]);
            $booking->book->decrement('stok');
            $booking->update(['status' => 'completed']);
        });

        return response()->json([
            'status' => 'success',
            'message' => "Peminjaman dikonfirmasi untuk {$booking->user->nama_lengkap}."
        ]);
    }

    public function confirmReturn($id)
    {
        $loan = Loan::findOrFail($id);

        if ($loan->status === 'kembali') {
            return response()->json(['message' => 'Peminjaman ini sudah dikembalikan.'], 400);
        }

        DB::transaction(function () use ($loan) {
            $jumlah   = $loan->jumlahBuku();
            $lateDays = $loan->lateDays();
            $denda    = $lateDays * $jumlah * (int) config('perpustakaan.denda_per_hari');

            $deposit        = (float) $loan->deposit;
            $potongan       = min($denda, $deposit);          // denda dipotong dari deposit
            $depositKembali = $deposit - $potongan;
            $kekurangan     = max(0, $denda - $deposit);      // kalau denda > deposit

            $loan->update([
                'tanggal_kembali' => now(),
                'status' => 'kembali',
                'denda' => $denda,
                'deposit_dikembalikan' => $depositKembali,
            ]);

            if ($denda > 0) {
                Fine::updateOrCreate(
                    ['loan_id' => $loan->id],
                    [
                        'hari_terlambat' => $lateDays,
                        'total_denda' => $denda,
                        'status_bayar' => $kekurangan > 0 ? 'belum' : 'lunas',
                    ]
                );
            }

            foreach ($loan->items as $item) {
                $item->book?->increment('stok', $item->jumlah);
            }
        });

        $msg = $loan->denda > 0
            ? 'Dikembalikan (telat). Denda Rp ' . number_format($loan->denda, 0, ',', '.')
                . ' dipotong dari deposit. Sisa deposit dikembalikan Rp ' . number_format($loan->deposit_dikembalikan, 0, ',', '.') . '.'
            : 'Dikembalikan tepat waktu. Deposit Rp ' . number_format($loan->deposit_dikembalikan, 0, ',', '.') . ' dikembalikan penuh.';

        return response()->json([
            'status' => 'success',
            'message' => $msg
        ]);
    }

    public function payFine($fineId)
    {
        $fine = Fine::findOrFail($fineId);
        $fine->update(['status_bayar' => 'lunas']);
        return response()->json([
            'status' => 'success',
            'message' => 'Denda ditandai lunas.'
        ]);
    }

    public function rejectBooking($bookingId)
    {
        $booking = Booking::findOrFail($bookingId);
        if ($booking->status === 'reserved') {
            $booking->update(['status' => 'cancelled']);
            return response()->json([
                'status' => 'success',
                'message' => 'Booking dibatalkan.'
            ]);
        }
        return response()->json(['message' => 'Booking tidak bisa dibatalkan.'], 400);
    }

    protected function refreshOverdue(): void
    {
        Loan::where('status', 'dipinjam')
            ->whereNotNull('tanggal_tenggat')
            ->whereDate('tanggal_tenggat', '<', now())
            ->update(['status' => 'terlambat']);
    }
}
