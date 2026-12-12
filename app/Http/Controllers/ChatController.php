<?php

namespace App\Http\Controllers;

use App\Models\ChatMessage;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ChatController extends Controller
{
    // ==========================================
    // SISI CUSTOMER
    // ==========================================

    // 1. Ambil Pesan Customer (Support Polling via after_id)
    public function getMessages(Request $request)
    {
        if (!Auth::check()) {
            return response()->json(['status' => 'error', 'message' => 'Unauthenticated'], 401);
        }

        $userId = Auth::id();
        $afterId = (int) $request->query('after_id', 0);

        $query = ChatMessage::with('sender')
            ->where(function ($q) use ($userId) {
                $q->where('sender_id', $userId)
                  ->orWhere('receiver_id', $userId);
            });

        if ($afterId > 0) {
            $query->where('id', '>', $afterId);
        }

        $messages = $query->orderBy('id', 'asc')->get();

        // Tandai pesan dari admin sebagai terbaca
        ChatMessage::where('receiver_id', $userId)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return response()->json([
            'status'   => 'success',
            'messages' => $messages->map(function ($m) use ($userId) {
                return [
                    'id'          => $m->id,
                    'is_me'       => $m->sender_id === $userId,
                    'sender_name' => $m->sender->name ?? 'Admin',
                    'message'     => $m->message,
                    'time'        => $m->created_at->format('H:i'),
                ];
            }),
        ]);
    }

    // 2. Kirim Pesan dari Customer ke Admin
    public function sendMessage(Request $request)
    {
        if (!Auth::check()) {
            return response()->json(['status' => 'error', 'message' => 'Unauthenticated'], 401);
        }

        $request->validate([
            'message'  => 'required|string|max:1000',
            'order_id' => 'nullable|exists:orders,id',
        ]);

        $admin = User::where('role', 'admin')->first();

        $message = ChatMessage::create([
            'sender_id'   => Auth::id(),
            'receiver_id' => $admin ? $admin->id : null,
            'order_id'    => $request->input('order_id'),
            'message'     => trim($request->input('message')),
            'is_read'     => false,
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => [
                'id'          => $message->id,
                'is_me'       => true,
                'sender_name' => Auth::user()->name,
                'message'     => $message->message,
                'time'        => $message->created_at->format('H:i'),
            ],
        ]);
    }

    // ==========================================
    // SISI ADMIN
    // ==========================================

    // 3. Tampilan Halaman Admin Chat
    public function adminIndex()
    {
        if (Auth::user()->role !== 'admin') {
            abort(403);
        }

        return view('admin.chat.index');
    }

    // 4. Daftar Percakapan Customer (Admin)
    public function getConversations()
    {
        if (Auth::user()->role !== 'admin') {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 403);
        }

        $customerIds = ChatMessage::whereHas('sender', function ($q) {
            $q->where('role', 'customer');
        })->pluck('sender_id')->merge(
            ChatMessage::whereHas('receiver', function ($q) {
                $q->where('role', 'customer');
            })->pluck('receiver_id')
        )->unique();

        $conversations = User::whereIn('id', $customerIds)->get()->map(function ($u) {
            $lastMsg = ChatMessage::where(function ($q) use ($u) {
                $q->where('sender_id', $u->id)->orWhere('receiver_id', $u->id);
            })->latest()->first();

            $unreadCount = ChatMessage::where('sender_id', $u->id)
                ->where('is_read', false)
                ->count();

            return [
                'id'           => $u->id,
                'name'         => $u->name,
                'email'        => $u->email,
                'last_message' => $lastMsg ? $lastMsg->message : 'Belum ada pesan',
                'last_time'    => $lastMsg ? $lastMsg->created_at->diffForHumans() : '',
                'unread'       => $unreadCount,
            ];
        });

        return response()->json([
            'status'        => 'success',
            'conversations' => $conversations,
        ]);
    }

    // 5. Ambil Riwayat Chat dengan Customer Tertentu (Admin Polling)
    public function getAdminMessages($customerId, Request $request)
    {
        if (Auth::user()->role !== 'admin') {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 403);
        }

        $customer = User::findOrFail($customerId);
        $afterId = (int) $request->query('after_id', 0);

        $query = ChatMessage::with('sender')
            ->where(function ($q) use ($customerId) {
                $q->where('sender_id', $customerId)
                  ->orWhere('receiver_id', $customerId);
            });

        if ($afterId > 0) {
            $query->where('id', '>', $afterId);
        }

        $messages = $query->orderBy('id', 'asc')->get();

        // Tandai pesan customer sebagai terbaca oleh admin
        ChatMessage::where('sender_id', $customerId)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return response()->json([
            'status'   => 'success',
            'customer' => [
                'id'    => $customer->id,
                'name'  => $customer->name,
                'email' => $customer->email,
            ],
            'messages' => $messages->map(function ($m) {
                return [
                    'id'          => $m->id,
                    'is_admin'    => $m->sender->role === 'admin',
                    'sender_name' => $m->sender->name,
                    'message'     => $m->message,
                    'time'        => $m->created_at->format('H:i'),
                ];
            }),
        ]);
    }

    // 6. Admin Membalas Pesan Customer
    public function sendAdminMessage(Request $request)
    {
        if (Auth::user()->role !== 'admin') {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'customer_id' => 'required|exists:users,id',
            'message'     => 'required|string|max:1000',
        ]);

        $message = ChatMessage::create([
            'sender_id'   => Auth::id(),
            'receiver_id' => $request->customer_id,
            'message'     => trim($request->message),
            'is_read'     => false,
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => [
                'id'          => $message->id,
                'is_admin'    => true,
                'sender_name' => Auth::user()->name,
                'message'     => $message->message,
                'time'        => $message->created_at->format('H:i'),
            ],
        ]);
    }
}
