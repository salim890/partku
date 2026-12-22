<?php

namespace App\Http\Controllers;

use App\Mail\OtpMail;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class AuthController extends Controller
{
    private const MAX_OTP_ATTEMPTS = 5;
    private const OTP_RESEND_COOLDOWN_SECONDS = 60;
    private const OTP_TTL_MINUTES = 10;

    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);

        $remember = $request->boolean('remember');

        if (Auth::attempt($credentials, $remember)) {
            $request->session()->regenerate();

            try {
                ActivityLog::create([
                    'user_id'     => Auth::id(),
                    'action'      => 'LOGIN_SUCCESS',
                    'description' => Auth::user()->name . ' berhasil login (' . Auth::user()->role . ').',
                    'ip_address'  => $request->ip(),
                ]);
            } catch (\Throwable $e) {}

            if (Auth::user()->role === 'admin') {
                return redirect()->intended(route('admin.dashboard'))->with('success', 'Selamat datang kembali, Admin PartKu!');
            }

            return redirect()->intended(route('home'))->with('success', 'Halo ' . Auth::user()->name . ', Anda berhasil masuk ke PartKu!');
        }

        try {
            ActivityLog::create([
                'user_id'     => null,
                'action'      => 'LOGIN_FAILED',
                'description' => 'Percobaan login gagal dengan email: ' . $request->email,
                'ip_address'  => $request->ip(),
            ]);
        } catch (\Throwable $e) {}

        return back()->withErrors(['email' => 'Email atau kata sandi yang Anda masukkan tidak sesuai.'])->onlyInput('email');
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|string|email|max:255|unique:users',
            'phone'    => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s]*$/'],
            'password' => 'required|string|min:8|confirmed',
            'terms'    => 'accepted',
        ], [
            'password.min'   => 'Password minimal harus terdiri dari 8 karakter.',
            'terms.accepted' => 'Anda harus menyetujui Kebijakan Privasi dan Syarat & Ketentuan PartKu.',
        ]);

        $otp = random_int(100000, 999999);

        $user = User::create([
            'name'             => trim($request->name),
            'email'            => trim($request->email),
            'phone'            => $request->filled('phone') ? trim($request->phone) : null,
            'password'         => Hash::make($request->password),
            'role'             => 'customer',
            'otp_code'         => Hash::make((string) $otp),
            'otp_expires_at'   => now()->addMinutes(self::OTP_TTL_MINUTES),
            'otp_attempts'     => 0,
            'otp_last_sent_at' => now(),
        ]);

        $this->dispatchOtpMail($user, $otp);

        session(['verify_email' => $user->email]);

        $msg = 'Kode OTP telah dikirim ke email Anda. Berlaku selama ' . self::OTP_TTL_MINUTES . ' menit.';
        return redirect()->route('verify.otp.form')->with('success', $msg);
    }

    public function showVerifyForm()
    {
        if (!session('verify_email')) {
            return redirect()->route('register');
        }
        return view('auth.verify-otp');
    }

    public function verifyOtp(Request $request)
    {
        $request->validate([
            'otp_code' => 'required|digits:6',
        ], [
            'otp_code.digits' => 'Kode OTP harus terdiri dari 6 digit angka.',
        ]);

        $email = session('verify_email');
        if (!$email) {
            return redirect()->route('register');
        }

        $user = User::where('email', $email)->first();
        if (!$user) {
            return redirect()->route('register');
        }

        if ($user->email_verified_at) {
            $request->session()->forget(['verify_email', 'otp_hint']);
            return redirect()->route('login')->with('info', 'Akun Anda sudah terverifikasi. Silakan login.');
        }

        if (!$user->otp_code || !$user->otp_expires_at || now()->greaterThan($user->otp_expires_at)) {
            return back()->withErrors(['otp_code' => 'Kode OTP sudah kedaluwarsa atau belum tersedia. Silakan kirim ulang OTP.']);
        }

        if ((int) $user->otp_attempts >= self::MAX_OTP_ATTEMPTS) {
            $user->update(['otp_code' => null, 'otp_expires_at' => null]);
            return back()->withErrors(['otp_code' => 'Batas percobaan OTP (5 kali) terlampaui. Silakan kirim ulang kode OTP baru.']);
        }

        // Verify hashed OTP securely
        if (Hash::check((string) $request->otp_code, (string) $user->otp_code)) {
            $user->update([
                'otp_code'          => null,
                'otp_expires_at'    => null,
                'otp_attempts'      => 0,
                'email_verified_at' => now(),
            ]);

            Auth::login($user);
            $request->session()->regenerate();
            $request->session()->forget(['verify_email', 'otp_hint']);

            try {
                ActivityLog::create([
                    'user_id'     => $user->id,
                    'action'      => 'REGISTER',
                    'description' => 'Mendaftar akun baru (Verified OTP).',
                    'ip_address'  => $request->ip(),
                ]);
            } catch (\Throwable $e) {}

            return redirect('/')->with('success', 'Akun berhasil diverifikasi! Selamat datang di PartKu.');
        }

        $newAttempts = (int) $user->otp_attempts + 1;
        $remaining = max(0, self::MAX_OTP_ATTEMPTS - $newAttempts);

        $update = ['otp_attempts' => $newAttempts];
        if ($newAttempts >= self::MAX_OTP_ATTEMPTS) {
            $update['otp_code'] = null;
            $update['otp_expires_at'] = null;
        }
        $user->update($update);

        $errorMsg = $remaining > 0
            ? "Kode OTP salah. Sisa percobaan: {$remaining} kali."
            : 'Kode OTP salah 5 kali berturut-turut. Kode lama dibatalkan, silakan kirim ulang OTP baru.';

        return back()->withErrors(['otp_code' => $errorMsg]);
    }

    public function resendOtp(Request $request)
    {
        $email = session('verify_email') ?: $request->input('email');
        if (!$email) {
            return redirect()->route('register')->with('error', 'Email verifikasi tidak ditemukan.');
        }

        $user = User::where('email', $email)->first();
        if (!$user) {
            return back()->withErrors(['otp_code' => 'Akun tidak ditemukan.']);
        }

        if ($user->email_verified_at) {
            $request->session()->forget(['verify_email', 'otp_hint']);
            return redirect()->route('login')->with('info', 'Akun Anda sudah terverifikasi.');
        }

        if ($user->otp_last_sent_at) {
            $elapsed = now()->diffInSeconds($user->otp_last_sent_at, true);
            if ($elapsed < self::OTP_RESEND_COOLDOWN_SECONDS) {
                $wait = self::OTP_RESEND_COOLDOWN_SECONDS - $elapsed;
                return back()->withErrors(['otp_code' => "Mohon tunggu {$wait} detik sebelum meminta kode OTP baru."]);
            }
        }

        $otp = random_int(100000, 999999);
        $user->update([
            'otp_code'         => Hash::make((string) $otp),
            'otp_expires_at'   => now()->addMinutes(self::OTP_TTL_MINUTES),
            'otp_attempts'     => 0,
            'otp_last_sent_at' => now(),
        ]);

        $this->dispatchOtpMail($user, $otp);
        session(['verify_email' => $user->email]);

        return back()->with('success', 'Kode OTP baru telah dikirim ke email Anda.');
    }

    public function logout(Request $request)
    {
        $userId = Auth::id();
        $userName = Auth::user()->name ?? 'Pengguna';
        if ($userId) {
            try {
                ActivityLog::create([
                    'user_id'     => $userId,
                    'action'      => 'LOGOUT',
                    'description' => $userName . ' keluar (logout) dari sistem.',
                    'ip_address'  => $request->ip(),
                ]);
            } catch (\Throwable $e) {}
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('info', 'Anda telah keluar dengan aman. Sesi sebelumnya telah diakhiri dan token keamanan diregenerasi.');
    }

    private function dispatchOtpMail(User $user, int $otp): void
    {
        try {
            Mail::to($user->email)->send(new OtpMail($otp));
        } catch (\Throwable $e) {
            Log::warning('Gagal kirim email OTP via Mailer: ' . $e->getMessage());
            // Only expose OTP fallback in non-production environments
            if (app()->environment('local', 'testing')) {
                session(['otp_hint' => $otp]);
            }
        }
    }
}
