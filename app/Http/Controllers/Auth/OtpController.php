<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Http\Request;

class OtpController extends Controller
{
    public function __construct(private OtpService $otp) {}

    public function getPendingUser($id)
    {
        $user = User::findOrFail($id);
        return response()->json([
            'email' => $user->email,
            'cooldown' => $this->otp->secondsUntilResend($user)
        ]);
    }

    public function verify(Request $request)
    {
        $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'code' => ['required', 'digits:6']
        ], [], ['code' => 'kode']);

        $user = User::findOrFail($request->input('user_id'));

        if (! $this->otp->verify($user, $request->input('code'))) {
            return response()->json([
                'message' => 'Kode salah atau sudah kedaluwarsa.'
            ], 422);
        }

        $user->forceFill(['email_verified_at' => now()])->save();

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'Email berhasil diverifikasi.',
            'token' => $token,
            'user' => $user
        ]);
    }

    public function resend(Request $request)
    {
        $request->validate([
            'user_id' => ['required', 'exists:users,id']
        ]);

        $user = User::findOrFail($request->input('user_id'));

        if ($this->otp->secondsUntilResend($user) > 0) {
            return response()->json([
                'message' => 'Tunggu sebentar sebelum mengirim ulang.',
                'cooldown' => $this->otp->secondsUntilResend($user)
            ], 422);
        }

        $this->otp->send($user);

        return response()->json([
            'message' => 'Kode baru telah dikirim ke email kamu.',
            'cooldown' => $this->otp->secondsUntilResend($user)
        ]);
    }
}