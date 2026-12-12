<?php

namespace App\Http\Controllers;

use App\Models\ChatMessage;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ConsultationController extends Controller
{
    // Halaman konsultasi (form diagnosa + live chat dengan admin)
    public function index()
    {
        $messages = collect();
        $admin = User::where('role', 'admin')->first();

        if (Auth::check() && $admin) {
            $userId = Auth::id();
            $messages = ChatMessage::where(function ($q) use ($userId, $admin) {
                $q->where('sender_id', $userId)->where('receiver_id', $admin->id);
            })->orWhere(function ($q) use ($userId, $admin) {
                $q->where('sender_id', $admin->id)->where('receiver_id', $userId);
            })->orderBy('created_at', 'asc')->get();

            // Tandai pesan dari admin sebagai terbaca
            ChatMessage::where('sender_id', $admin->id)
                ->where('receiver_id', $userId)
                ->where('is_read', false)
                ->update(['is_read' => true]);
        }

        return view('konsultasi', compact('messages', 'admin'));
    }

    // Kirim formulir diagnosa langsung ke Chat Admin
    public function send(Request $request)
    {
        $request->validate([
            'motor'      => 'required|string',
            'tahun'      => 'required|numeric|min:2010|max:2026',
            'complaint'  => 'required|string|min:5|max:1000',
        ]);

        if (!Auth::check()) {
            return redirect()->route('login')->with('error', 'Silakan login terlebih dahulu untuk mengirim konsultasi langsung ke Admin.');
        }

        $admin = User::where('role', 'admin')->first();
        if (!$admin) {
            return back()->with('error', 'Admin sedang tidak aktif.');
        }

        $formattedMessage = "🏍️ [KONSULTASI & DIAGNOSA MOTOR]\n" .
            "Model: Honda {$request->motor}\n" .
            "Tahun: {$request->tahun}\n" .
            "Keluhan: " . trim($request->complaint);

        ChatMessage::create([
            'sender_id'   => Auth::id(),
            'receiver_id' => $admin->id,
            'message'     => $formattedMessage,
            'is_read'     => false,
        ]);

        return redirect()->route('konsultasi')->with('success', 'Keluhan Anda berhasil dikirim ke Admin PartKu! Admin akan membalas di jendela obrolan di bawah.');
    }

    // Reset percakapan lokal jika diperlukan
    public function clear()
    {
        return redirect()->route('konsultasi')->with('success', 'Percakapan tetap tersimpan di riwayat akun Anda.');
    }
}
