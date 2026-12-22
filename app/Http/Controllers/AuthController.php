<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\ActivityLog;
use App\Mail\OtpMail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class AuthController extends Controller
{
    public function showLogin() 
    { 
        return view('auth.login'); 
    }
    
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email', 
            'password' => 'required'
        ]);

        $remember = $request->boolean('remember');

        if (Auth::attempt($credentials, $remember)) {
            $request->session()->regenerate();
            
            ActivityLog::create([
                'user_id' => Auth::id(), 
                'action' => 'LOGIN_SUCCESS', 
                'description' => Auth::user()->name . ' berhasil login (' . Auth::user()->role . ').', 
                'ip_address' => $request->ip()
            ]);

            if (Auth::user()->role === 'admin') {
                return redirect()->intended(route('admin.dashboard'))->with('success', 'Selamat datang kembali, Admin PartKu!');
            }

            return redirect()->intended(route('home'))->with('success', 'Halo ' . Auth::user()->name . ', Anda berhasil masuk ke PartKu!');
        }

        ActivityLog::create([
            'user_id' => null, 
            'action' => 'LOGIN_FAILED', 
            'description' => 'Percobaan login gagal dengan email: ' . $request->email, 
            'ip_address' => $request->ip()
        ]);

        return back()->withErrors(['email' => 'Email atau kata sandi yang Anda masukkan tidak sesuai.'])->onlyInput('email');
    }

    public function showRegister() { return view('auth.register'); }

    public function register(Request $request)
    {
        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|string|email|max:255|unique:users',
            'phone'    => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s]*$/'],
            'password' => 'required|string|min:6|confirmed',
            'terms'    => 'accepted',
        ], [
            'terms.accepted' => 'Anda harus menyetujui Kebijakan Privasi dan Syarat & Ketentuan PartKu.',
        ]);

        // Generate 6 digit OTP
        $otp = random_int(100000, 999999);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->filled('phone') ? trim($request->phone) : null,
            'password' => Hash::make($request->password),
            'role' => 'customer',
            'otp_code' => $otp,
            'otp_expires_at' => now()->addMinutes(10),
        ]);

        // Kirim Email
        try {
            Mail::to($user->email)->send(new OtpMail($otp));
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::warning('Gagal kirim email OTP via Mailer: ' . $e->getMessage());
            // Fallback development: Simpan kode OTP di session agar verifikasi tetap dapat dilakukan
            session(['otp_hint' => $otp]);
        }

        // Jangan login otomatis. Simpan email di session untuk verifikasi.
        session(['verify_email' => $user->email]);

        $msg = session('otp_hint') 
            ? 'Kode OTP Anda: ' . $otp . ' (Gunakan kode ini untuk verifikasi akun).' 
            : 'Kode OTP telah dikirim ke email kamu.';

        return redirect()->route('verify.otp.form')->with('success', $msg);
    }

    // Halaman Form Input OTP
    public function showVerifyForm()
    {
        if (!session('verify_email')) {
            return redirect()->route('register');
        }
        return view('auth.verify-otp');
    }

    // Proses Validasi OTP
    public function verifyOtp(Request $request)
    {
        $request->validate(['otp_code' => 'required|numeric|digits:6']);

        $email = session('verify_email');
        if (!$email) return redirect()->route('register');

        $user = User::where('email', $email)->first();

        if (!$user) return redirect()->route('register');

        // Cek apakah OTP cocok dan belum kedaluwarsa
        if ($user->otp_code && (string) $user->otp_code === (string) $request->otp_code && $user->otp_expires_at && now()->lessThanOrEqualTo($user->otp_expires_at)) {
            // OTP Benar
            $user->update([
                'otp_code' => null, 
                'otp_expires_at' => null,
                'email_verified_at' => now()
            ]);

            Auth::login($user);
            $request->session()->regenerate();
            $request->session()->forget(['verify_email', 'otp_hint']);
            
            ActivityLog::create(['user_id' => $user->id, 'action' => 'REGISTER', 'description' => 'Mendaftar akun baru (Verified OTP).', 'ip_address' => $request->ip()]);
            
            return redirect('/')->with('success', 'Akun berhasil diverifikasi! Selamat datang di PartKu.');
        }

        return back()->withErrors(['otp_code' => 'Kode OTP salah atau sudah kedaluwarsa.']);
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
}