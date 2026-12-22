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

        // Tandai pesan masuk dari admin sebagai terbaca jika widget sedang terbuka
        if ($request->boolean('mark_read', true)) {
            ChatMessage::where('receiver_id', $userId)
                ->where('sender_id', '!=', $userId)
                ->where('is_read', false)
                ->update(['is_read' => true]);
        }

        $unreadCount = ChatMessage::where('receiver_id', $userId)
            ->where('sender_id', '!=', $userId)
            ->where('is_read', false)
            ->count();

        return response()->json([
            'status'       => 'success',
            'unread_count' => $unreadCount,
            'messages'     => $messages->map(function ($m) use ($userId) {
                return [
                    'id'          => $m->id,
                    'is_me'       => (int) $m->sender_id === (int) $userId,
                    'sender_name' => $m->sender->name ?? 'Admin PartKu',
                    'message'     => $m->message,
                    'is_read'     => (bool) $m->is_read,
                    'date'        => $m->created_at ? $m->created_at->format('d M Y') : '',
                    'time'        => $m->created_at ? $m->created_at->format('H:i') : '',
                ];
            })->values(),
        ]);
    }

    public function getCustomerUnreadCount()
    {
        if (!Auth::check()) {
            return response()->json(['status' => 'error', 'unread' => 0], 401);
        }

        $unread = ChatMessage::where('receiver_id', Auth::id())
            ->where('sender_id', '!=', Auth::id())
            ->where('is_read', false)
            ->count();

        return response()->json(['status' => 'success', 'unread' => $unread]);
    }

    public function sendMessage(Request $request)
    {
        if (!Auth::check()) {
            return response()->json(['status' => 'error', 'message' => 'Unauthenticated'], 401);
        }

        $request->validate([
            'message'  => 'required|string|max:1000',
            'order_id' => 'nullable|exists:orders,id',
        ]);

        $admin = User::where('role', 'admin')->orderBy('id', 'asc')->first();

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
                'is_read'     => false,
                'date'        => $message->created_at ? $message->created_at->format('d M Y') : '',
                'time'        => $message->created_at ? $message->created_at->format('H:i') : '',
            ],
        ]);
    }

    // ==========================================
    // SISI ADMIN
    // ==========================================

    public function adminIndex()
    {
        if (Auth::user()->role !== 'admin') {
            abort(403);
        }

        return view('admin.chat.index');
    }

    public function getAdminUnreadCount()
    {
        if (Auth::user()->role !== 'admin') {
            return response()->json(['status' => 'error', 'unread' => 0], 403);
        }

        $unread = ChatMessage::whereHas('sender', function ($q) {
                $q->where('role', '!=', 'admin');
            })
            ->where('is_read', false)
            ->count();

        return response()->json(['status' => 'success', 'unread' => $unread]);
    }

    public function getConversations(Request $request)
    {
        if (Auth::user()->role !== 'admin') {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 403);
        }

        $search = trim((string) $request->query('search', ''));
        $searchLower = mb_strtolower($search);

        $customerIds = ChatMessage::whereHas('sender', function ($q) {
                $q->where('role', '!=', 'admin');
            })->pluck('sender_id')
            ->merge(
                ChatMessage::whereHas('receiver', function ($q) {
                    $q->where('role', '!=', 'admin');
                })->pluck('receiver_id')
            )
            ->filter()
            ->unique()
            ->values();

        $conversations = User::whereIn('id', $customerIds)
            ->get()
            ->map(function ($u) use ($searchLower) {
                $userMessagesQuery = ChatMessage::where(function ($q) use ($u) {
                    $q->where('sender_id', $u->id)->orWhere('receiver_id', $u->id);
                });

                $lastMsg = (clone $userMessagesQuery)->orderBy('id', 'desc')->first();

                $unreadCount = ChatMessage::where('sender_id', $u->id)
                    ->where('is_read', false)
                    ->count();

                $matchedMessage = false;
                if ($searchLower !== '') {
                    $matchedMessage = (clone $userMessagesQuery)
                        ->whereRaw('LOWER(message) LIKE ?', ['%' . $searchLower . '%'])
                        ->exists();
                }

                $matchesSearch = $searchLower === ''
                    || str_contains(mb_strtolower($u->name ?? ''), $searchLower)
                    || str_contains(mb_strtolower($u->email ?? ''), $searchLower)
                    || $matchedMessage;

                return [
                    'id'              => $u->id,
                    'name'            => $u->name,
                    'email'           => $u->email,
                    'last_message'    => $lastMsg ? $lastMsg->message : 'Belum ada pesan',
                    'last_message_id' => $lastMsg ? $lastMsg->id : 0,
                    'last_time'       => $lastMsg && $lastMsg->created_at ? $lastMsg->created_at->diffForHumans() : '',
                    'unread'          => $unreadCount,
                    'matches'         => $matchesSearch,
                ];
            })
            ->filter(fn ($c) => $c['matches'])
            ->sortByDesc('last_message_id')
            ->values()
            ->map(function ($c) {
                unset($c['matches']);
                return $c;
            });

        $totalUnread = ChatMessage::whereHas('sender', function ($q) {
                $q->where('role', '!=', 'admin');
            })
            ->where('is_read', false)
            ->count();

        return response()->json([
            'status'        => 'success',
            'total_unread'  => $totalUnread,
            'conversations' => $conversations,
        ]);
    }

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
                    'is_admin'    => $m->sender && $m->sender->role === 'admin',
                    'sender_name' => $m->sender ? $m->sender->name : 'Pengguna',
                    'message'     => $m->message,
                    'is_read'     => (bool) $m->is_read,
                    'date'        => $m->created_at ? $m->created_at->format('d M Y') : '',
                    'time'        => $m->created_at ? $m->created_at->format('H:i') : '',
                ];
            })->values(),
        ]);
    }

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
                'is_read'     => false,
                'date'        => $message->created_at ? $message->created_at->format('d M Y') : '',
                'time'        => $message->created_at ? $message->created_at->format('H:i') : '',
            ],
        ]);
    }
}
