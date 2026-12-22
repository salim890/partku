<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function orders(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $tab = strtolower(trim((string) $request->query('status', 'all')));

        $allOrders = Order::with('items.product')
            ->where('user_id', auth()->id())
            ->orderBy('created_at', 'desc')
            ->get();

        $tabCounts = OrderController::computeTabCounts($allOrders);
        $orders = OrderController::filterOrdersCollection($allOrders, $search, $tab);

        return view('customer.orders', [
            'orders'    => $orders,
            'tabCounts' => $tabCounts,
            'activeTab' => $tab,
            'search'    => $search,
        ]);
    }

    public function orderDetail($id)
    {
        $order = Order::with('items.product')
            ->where('user_id', auth()->id())
            ->findOrFail($id);

        return view('order-sukses', compact('order'));
    }
}
