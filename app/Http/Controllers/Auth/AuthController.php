<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ], [], ['email' => 'email', 'password' => 'kata sandi']);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return response()->json(['message' => 'Email atau kata sandi salah.'], 401);
        }

        $user = Auth::user();

        if ($user->status_keanggotaan === 'nonaktif') {
            Auth::logout();
            return response()->json(['message' => 'Akun Anda telah dinonaktifkan oleh admin. Silakan hubungi admin.'], 403);
        }
        $verified = !is_null($user->email_verified_at);

        if (!$verified) {
            $otp = app(\App\Services\OtpService::class);
            if ($otp->secondsUntilResend($user) === 0) {
                $otp->send($user);
            }

            return response()->json([
                'verified' => false,
                'user_id' => $user->id,
                'message' => 'Verifikasi email kamu dulu. Kode OTP sudah dikirim.'
            ]);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'verified' => true,
            'token' => $token,
            'user' => $user
        ]);
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'no_telp' => ['nullable', 'string', 'max:20'],
            'alamat' => ['nullable', 'string', 'max:255'],
            'password' => ['required', 'confirmed', Password::min(6)],
        ]);

        $user = User::create([
            'nama_lengkap' => $data['nama_lengkap'],
            'email' => $data['email'],
            'no_telp' => $data['no_telp'] ?? null,
            'alamat' => $data['alamat'] ?? null,
            'password' => $data['password'],
            'role' => 'anggota',
        ]);

        app(\App\Services\OtpService::class)->send($user);

        return response()->json([
            'message' => 'Kami mengirim kode verifikasi ke email kamu.',
            'user_id' => $user->id
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Logout berhasil.'
        ]);
    }
}
