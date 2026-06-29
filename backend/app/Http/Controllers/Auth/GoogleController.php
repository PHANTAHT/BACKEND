<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class GoogleController extends Controller
{
    public function redirect()
    {
        if (! config('services.google.client_id')) {
            $frontendUrl = config('services.frontend.url', 'http://127.0.0.1:8000') 
                . '/login?error=' . urlencode('Login dengan Google belum dikonfigurasi.');
            return redirect()->away($frontendUrl);
        }

        return Socialite::driver('google')->stateless()->redirect();
    }

    public function callback()
    {
        try {
            $googleUser = Socialite::driver('google')->stateless()->user();
        } catch (Throwable $e) {
            $frontendUrl = config('services.frontend.url', 'http://127.0.0.1:8000') 
                . '/login?error=' . urlencode('Gagal login dengan Google. Coba lagi.');
            return redirect()->away($frontendUrl);
        }

        $user = User::where('google_id', $googleUser->getId())
            ->orWhere('email', $googleUser->getEmail())
            ->first();

        if ($user && $user->status_keanggotaan === 'nonaktif') {
            $frontendUrl = config('services.frontend.url', 'http://127.0.0.1:8000') 
                . '/login?error=' . urlencode('Akun Anda telah dinonaktifkan oleh admin. Silakan hubungi admin.');
            return redirect()->away($frontendUrl);
        }

        if ($user) {
            $user->update([
                'google_id' => $googleUser->getId(),
                'avatar' => $user->avatar ?: $googleUser->getAvatar(),
            ]);
        } else {
            $user = User::create([
                'nama_lengkap' => $googleUser->getName() ?: 'Pengguna Google',
                'email' => $googleUser->getEmail(),
                'google_id' => $googleUser->getId(),
                'avatar' => $googleUser->getAvatar(),
                'role' => 'anggota',
                'status_keanggotaan' => 'aktif',
                'password' => bcrypt(Str::random(32)),
                'email_verified_at' => now(),
            ]);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        $frontendUrl = config('services.frontend.url', 'http://127.0.0.1:8000') 
            . '/auth/google/callback?token=' . $token . '&role=' . $user->role;

        return redirect()->away($frontendUrl);
    }
}