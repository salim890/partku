<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Review;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function store(Request $request, $order_id, $product_id)
    {
        $request->validate([
            'rating'  => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:500',
        ]);

        $order = Order::where('id', $order_id)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        if (OrderStatus::normalize((string) $order->status) !== OrderStatus::COMPLETED) {
            return back()->with('error', 'Anda hanya bisa memberi ulasan untuk pesanan berstatus Selesai (Verified Purchase).');
        }

        // Verify the product was actually part of this order
        if (!$order->items()->where('product_id', $product_id)->exists()) {
            abort(403, 'Produk tidak ditemukan dalam pesanan ini.');
        }

        // Prevent duplicate reviews for the same order item
        $alreadyReviewed = Review::where('user_id', auth()->id())
            ->where('order_id', $order_id)
            ->where('product_id', $product_id)
            ->exists();

        if ($alreadyReviewed) {
            return back()->with('error', 'Anda sudah memberikan ulasan untuk produk pada pesanan ini.');
        }

        try {
            Review::create([
                'user_id'    => auth()->id(),
                'product_id' => $product_id,
                'order_id'   => $order_id,
                'rating'     => (int) $request->rating,
                'comment'    => $request->comment ? trim($request->comment) : null,
            ]);
        } catch (QueryException $e) {
            return back()->with('error', 'Anda sudah memberikan ulasan untuk produk pada pesanan ini.');
        }

        return back()->with('success', 'Terima kasih! Ulasan Anda berhasil dikirim.');
    }
}
