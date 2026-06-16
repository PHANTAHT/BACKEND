<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class OtpController extends Controller
{
    public function __construct(private OtpService $otp) {}

    public function show(Request $request)
    {
        if (! $user = $this->pendingUser($request)) {
            return redirect()->route('login');
        }

        return view('auth.otp', [
            'email' => $user->email,
            'cooldown' => $this->otp->secondsUntilResend($user),
        ]);
    }

    public function verify(Request $request)
    {
        if (! $user = $this->pendingUser($request)) {
            return redirect()->route('login');
        }

        $request->validate(['code' => ['required', 'digits:6']], [], ['code' => 'kode']);

        if (! $this->otp->verify($user, $request->input('code'))) {
            return back()->withErrors(['code' => 'Kode salah atau sudah kedaluwarsa.']);
        }

        $user->forceFill(['email_verified_at' => now()])->save();
        $request->session()->forget('otp_user_id');

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('member.home')->with('status', 'Email berhasil diverifikasi. Selamat datang!');
    }

    public function resend(Request $request)
    {
        if (! $user = $this->pendingUser($request)) {
            return redirect()->route('login');
        }

        if ($this->otp->secondsUntilResend($user) > 0) {
            return back()->with('info', 'Tunggu sebentar sebelum mengirim ulang.');
        }

        $this->otp->send($user);

        return back()->with('status', 'Kode baru telah dikirim ke email kamu.');
    }

    private function pendingUser(Request $request): ?User
    {
        $id = $request->session()->get('otp_user_id');
        return $id ? User::find($id) : null;
    }
}