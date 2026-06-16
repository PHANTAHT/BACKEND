<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Mail\BookingConfirmedMail;
use App\Models\Booking;
use App\Services\MidtransService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class PaymentController extends Controller
{
    public function __construct(private MidtransService $midtrans) {}

    /**
     * Webhook dari Midtrans — harus exclude CSRF.
     */
    public function webhook(Request $request)
    {
        try {
            $result  = $this->midtrans->handleWebhook();
            $booking = Booking::where('midtrans_order_id', $result['order_id'])->firstOrFail();

            // Idempotent — skip kalau sudah diproses
            if ($booking->payment_status === 'paid') {
                return response()->json(['message' => 'already processed']);
            }

            if ($result['status'] === 'paid') {
                $booking->update([
                    'payment_status' => 'paid',
                    'status'         => 'reserved',
                ]);

                $booking->load('book', 'user');
                Mail::to($booking->user->email)->send(new BookingConfirmedMail($booking));

            } elseif (in_array($result['status'], ['failed', 'expired'])) {
                $booking->update([
                    'payment_status' => $result['status'],
                    'status'         => 'cancelled',
                ]);
            }

        } catch (\Exception $e) {
            Log::error('Midtrans webhook error: ' . $e->getMessage());
            return response()->json(['message' => 'error'], 500);
        }

        return response()->json(['message' => 'ok']);
    }

    /**
     * Halaman status setelah bayar (redirect dari Snap).
     */
    public function finish(Booking $booking)
    {
        $booking->refresh();
        return redirect()->route('member.bookings')
            ->with('status', match($booking->payment_status) {
                'paid'    => "Pembayaran berhasil! Kode booking kamu: {$booking->kode_booking}.",
                'failed'  => 'Pembayaran gagal. Silakan coba lagi.',
                'expired' => 'Waktu pembayaran habis. Silakan booking ulang.',
                default   => 'Pembayaran sedang diproses.',
            });
    }
}