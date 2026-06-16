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

        return view('admin.loans.index', compact('openLoans', 'reservedBookings'));
    }

    public function history()
    {
        $loans = Loan::with(['user', 'items.book', 'fine'])->latest()->paginate(20);
        return view('admin.loans.history', compact('loans'));
    }

    /**
     * Konfirmasi peminjaman dari kode booking (admin serahkan buku fisik).
     */
    public function confirmFromBooking(Request $request)
    {
        $request->validate(['kode_booking' => ['required', 'string']]);

        $booking = Booking::with('book', 'user')
            ->where('kode_booking', $request->string('kode_booking'))
            ->where('status', 'reserved')
            ->first();

        if (! $booking) {
            return back()->with('error', 'Kode booking tidak valid atau sudah diproses.');
        }

        if ($booking->book->stok < 1) {
            return back()->with('error', 'Stok buku habis.');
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

        return back()->with('status', "Peminjaman dikonfirmasi untuk {$booking->user->nama_lengkap}.");
    }

    /**
     * Konfirmasi pengembalian. Hitung denda jika terlambat.
     */
    public function confirmReturn(Loan $loan)
    {
        if ($loan->status === 'kembali') {
            return back()->with('error', 'Peminjaman ini sudah dikembalikan.');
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
                        // lunas otomatis kalau terpotong penuh dari deposit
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

        return back()->with('status', $msg);
    }
    public function payFine(Fine $fine)
    {
        $fine->update(['status_bayar' => 'lunas']);
        return back()->with('status', 'Denda ditandai lunas.');
    }

    public function rejectBooking(Booking $booking)
    {
        if ($booking->status === 'reserved') {
            $booking->update(['status' => 'cancelled']);
            return back()->with('status', 'Booking dibatalkan.');
        }
        return back()->with('error', 'Booking tidak bisa dibatalkan.');
    }

    /**
     * Tandai pinjaman yang lewat tenggat sebagai "terlambat".
     */
    protected function refreshOverdue(): void
    {
        Loan::where('status', 'dipinjam')
            ->whereNotNull('tanggal_tenggat')
            ->whereDate('tanggal_tenggat', '<', now())
            ->update(['status' => 'terlambat']);
    }
}
