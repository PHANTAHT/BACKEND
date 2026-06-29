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
     * Webhook dari Midtrans.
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
                try {
                    Mail::to($booking->user->email)->send(new BookingConfirmedMail($booking));
                } catch (\Exception $mailEx) {
                    Log::error('Mail sending failed in Midtrans webhook: ' . $mailEx->getMessage());
                }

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
     * Redirect dari Midtrans setelah pembayaran selesai.
     */
    public function finish($bookingId)
    {
        $booking = Booking::findOrFail($bookingId);
        $booking->refresh();

        $status = match($booking->payment_status) {
            'paid'    => 'success',
            'failed'  => 'failed',
            'expired' => 'expired',
            default   => 'pending',
        };

        $frontendUrl = config('services.frontend.url', 'http://127.0.0.1:8000') 
            . '/member/bookings?payment_status=' . $status;

        return redirect()->away($frontendUrl);
    }
}