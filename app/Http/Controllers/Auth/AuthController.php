<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ], [], ['email' => 'email', 'password' => 'kata sandi']);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withErrors(['email' => 'Email atau kata sandi salah.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();
        $user = Auth::user();
        if (is_null($user->email_verified_at)) {
            Auth::logout();
            $request->session()->put('otp_user_id', $user->id);

            $otp = app(\App\Services\OtpService::class);
            if ($otp->secondsUntilResend($user) === 0) {
                $otp->send($user);
            }

            return redirect()->route('otp.show')
                ->with('info', 'Verifikasi email kamu dulu. Kode sudah dikirim.');
        }

        return redirect()->intended(
            Auth::user()->isAdmin() ? route('admin.dashboard') : route('member.home')
        );
    }

    public function showRegister()
    {
        return view('auth.register');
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

        // Jangan login dulu — kirim kode OTP ke email.
        $request->session()->put('otp_user_id', $user->id);
        app(\App\Services\OtpService::class)->send($user);

        return redirect()->route('otp.show')
            ->with('status', 'Kami mengirim kode verifikasi ke email kamu.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('landing');
    }
}
