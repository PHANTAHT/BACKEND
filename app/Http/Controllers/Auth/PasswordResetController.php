<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class PasswordResetController extends Controller
{
    public function __construct(private OtpService $otp) {}

    public function sendOtp(Request $request)
    {
        $request->validate(
            ['email' => ['required', 'email', 'exists:users,email']],
            ['email.exists' => 'Email tidak terdaftar.'],
            ['email' => 'email']
        );

        $user = User::where('email', $request->email)->first();
        $this->otp->send($user);

        return response()->json([
            'message' => 'Kode verifikasi telah dikirim ke email kamu.',
            'user_id' => $user->id
        ]);
    }

    public function verifyOtp(Request $request)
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

        return response()->json([
            'message' => 'OTP terverifikasi. Silakan masukkan kata sandi baru.'
        ]);
    }

    public function resendOtp(Request $request)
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
            'message' => 'Kode baru telah dikirim.',
            'cooldown' => $this->otp->secondsUntilResend($user)
        ]);
    }

    public function reset(Request $request)
    {
        $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'code' => ['required', 'digits:6'],
            'password' => ['required', 'min:8', 'confirmed'],
        ], [], ['password' => 'kata sandi']);

        $user = User::findOrFail($request->user_id);

        if (! $this->otp->verify($user, $request->input('code'))) {
            return response()->json([
                'message' => 'Kode OTP salah atau sudah kedaluwarsa.'
            ], 422);
        }

        $user->forceFill(['password' => Hash::make($request->password)])->save();

        return response()->json([
            'message' => 'Kata sandi berhasil diubah. Silakan masuk.'
        ]);
    }
}