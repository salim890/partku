<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;

class ForgotPasswordController extends Controller
{
    // Halaman form "Masukkan Email"
    public function showLinkRequestForm()
    {
        return view('auth.forgot-password');
    }

    // Proses kirim link reset ke email menggunakan Mail Server
    public function sendResetLinkEmail(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        $user = User::where('email', $request->email)->first();
        if (!$user) {
            return back()->withErrors(['email' => 'Email tidak terdaftar di sistem kami.']);
        }

        try {
            $status = Password::sendResetLink(
                $request->only('email')
            );

            if ($status === Password::RESET_LINK_SENT) {
                return back()->with([
                    'success' => 'Tautan reset password berhasil dikirim ke ' . $request->email . '. Silakan periksa kotak masuk (Inbox) atau folder Spam Anda.'
                ]);
            }

            return back()->withErrors(['email' => __($status)]);
        } catch (\Throwable $e) {
            Log::warning('Mail Transport Exception on password reset: ' . $e->getMessage());

            if (app()->environment('local', 'testing')) {
                $token = Password::broker()->createToken($user);
                $resetUrl = route('password.reset', ['token' => $token, 'email' => $user->email]);
                return back()->with([
                    'success'   => 'Mode pengembangan lokal: gunakan tautan reset password berikut.',
                    'reset_url' => $resetUrl,
                ]);
            }

            return back()->withErrors(['email' => 'Gagal mengirim email reset password saat ini. Silakan coba beberapa saat lagi atau hubungi admin.']);
        }
    }

    // Halaman form "Password Baru" (setelah klik link di email)
    public function showResetForm(Request $request, $token)
    {
        return view('auth.reset-password', ['token' => $token, 'email' => $request->email]);
    }

    // Proses simpan password baru
    public function reset(Request $request)
    {
        $request->validate([
            'token'    => 'required',
            'email'    => 'required|email',
            'password' => 'required|min:8|confirmed',
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => Hash::make($password)
                ])->setRememberToken(\Str::random(60));
                $user->save();
            }
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('success', 'Password Anda berhasil diperbarui! Silakan masuk dengan password baru.')
            : back()->withErrors(['email' => [__($status)]]);
    }
}
