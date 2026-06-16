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

    // 1) Form minta email
    public function request()
    {
        return view('auth.forgot-password');
    }

    // 2) Kirim OTP ke email
    public function sendOtp(Request $request)
    {
        $request->validate(
            ['email' => ['required', 'email', 'exists:users,email']],
            ['email.exists' => 'Email tidak terdaftar.'],
            ['email' => 'email']
        );

        $user = User::where('email', $request->email)->first();
        $this->otp->send($user);

        $request->session()->put('pw_reset_user_id', $user->id);
        $request->session()->forget('pw_reset_verified');

        return redirect()->route('password.otp')
            ->with('status', 'Kode verifikasi telah dikirim ke email kamu.');
    }

    // 3) Halaman input OTP
    public function showOtp(Request $request)
    {
        if (! $user = $this->pendingUser($request)) {
            return redirect()->route('password.request');
        }

        return view('auth.reset-otp', [
            'email' => $user->email,
            'cooldown' => $this->otp->secondsUntilResend($user),
        ]);
    }

    // 4) Verifikasi OTP
    public function verifyOtp(Request $request)
    {
        if (! $user = $this->pendingUser($request)) {
            return redirect()->route('password.request');
        }

        $request->validate(['code' => ['required', 'digits:6']], [], ['code' => 'kode']);

        if (! $this->otp->verify($user, $request->input('code'))) {
            return back()->withErrors(['code' => 'Kode salah atau sudah kedaluwarsa.']);
        }

        $request->session()->put('pw_reset_verified', true);

        return redirect()->route('password.reset');
    }

    // 5) Kirim ulang OTP
    public function resendOtp(Request $request)
    {
        if (! $user = $this->pendingUser($request)) {
            return redirect()->route('password.request');
        }

        if ($this->otp->secondsUntilResend($user) > 0) {
            return back()->with('info', 'Tunggu sebentar sebelum mengirim ulang.');
        }

        $this->otp->send($user);

        return back()->with('status', 'Kode baru telah dikirim.');
    }

    // 6) Form password baru (hanya jika OTP sudah terverifikasi)
    public function showReset(Request $request)
    {
        if (! $this->pendingUser($request) || ! $request->session()->get('pw_reset_verified')) {
            return redirect()->route('password.request');
        }

        return view('auth.reset-password');
    }

    // 7) Simpan password baru
    public function reset(Request $request)
    {
        if (! $user = $this->pendingUser($request)) {
            return redirect()->route('password.request');
        }
        if (! $request->session()->get('pw_reset_verified')) {
            return redirect()->route('password.request');
        }

        $request->validate(
            ['password' => ['required', 'min:8', 'confirmed']],
            [],
            ['password' => 'kata sandi']
        );

        $user->forceFill(['password' => Hash::make($request->password)])->save();
        $request->session()->forget(['pw_reset_user_id', 'pw_reset_verified']);

        return redirect()->route('login')
            ->with('status', 'Kata sandi berhasil diubah. Silakan masuk.');
    }

    private function pendingUser(Request $request): ?User
    {
        $id = $request->session()->get('pw_reset_user_id');
        return $id ? User::find($id) : null;
    }
}