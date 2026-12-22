<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function edit()
    {
        $user = Auth::user();
        return view('profile.edit', compact('user'));
    }

    public function updateProfile(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'name'  => 'required|string|min:2|max:120',
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s]*$/'],
        ], [
            'email.unique' => 'Email tersebut sudah digunakan oleh akun lain.',
            'phone.regex'  => 'Nomor HP hanya boleh berisi angka, spasi, + atau -.',
        ]);

        $user->update([
            'name'  => trim($validated['name']),
            'email' => trim($validated['email']),
            'phone' => isset($validated['phone']) ? trim($validated['phone']) : null,
        ]);

        try {
            ActivityLog::create([
                'user_id'     => $user->id,
                'action'      => 'PROFILE_UPDATE',
                'description' => $user->name . ' memperbarui informasi profil akun.',
                'ip_address'  => $request->ip(),
            ]);
        } catch (\Throwable $e) {}

        return back()->with('success', 'Profil akun Anda berhasil diperbarui.');
    }

    public function updatePassword(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'current_password' => 'required|string',
            'password'         => 'required|string|min:8|confirmed|different:current_password',
        ], [
            'current_password.required'  => 'Masukkan password lama Anda untuk verifikasi keamanan.',
            'password.min'               => 'Password baru minimal terdiri dari 8 karakter.',
            'password.confirmed'         => 'Konfirmasi password baru tidak cocok.',
            'password.different'         => 'Password baru harus berbeda dari password lama.',
        ]);

        if (!Hash::check($request->current_password, $user->password)) {
            return back()->withErrors([
                'current_password' => 'Password lama yang Anda masukkan tidak sesuai.',
            ])->with('error', 'Gagal mengganti password: Password lama tidak sesuai.');
        }

        $user->update([
            'password' => Hash::make($request->password),
        ]);

        // Regenerasi sesi untuk keamanan setelah perubahan password
        $request->session()->regenerate();

        try {
            ActivityLog::create([
                'user_id'     => $user->id,
                'action'      => 'PASSWORD_CHANGE',
                'description' => $user->name . ' (' . $user->role . ') berhasil mengganti password akun.',
                'ip_address'  => $request->ip(),
            ]);
        } catch (\Throwable $e) {}

        return back()->with('success', 'Password akun Anda berhasil diperbarui! Gunakan password baru pada sesi login berikutnya.');
    }
}
