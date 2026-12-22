<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index()
    {
        $cartData = $this->buildCartPayload();
        return view('cart', [
            'items' => $cartData['items'],
            'total' => $cartData['total'],
        ]);
    }

    public function summary()
    {
        $cartData = $this->buildCartPayload();

        return response()->json([
            'status'          => 'success',
            'count'           => $cartData['count'],
            'total'           => $cartData['total'],
            'formatted_total' => 'Rp ' . number_format($cartData['total'], 0, ',', '.'),
            'items'           => collect($cartData['items'])->map(function ($item) {
                return [
                    'key'                => $item['key'],
                    'product_id'         => $item['product']->id,
                    'name'               => $item['product']->name,
                    'slug'               => $item['product']->slug,
                    'part_number'        => $item['product']->part_number,
                    'image_url'          => $item['product']->image_url,
                    'variant_name'       => $item['variant_name'],
                    'qty'                => $item['qty'],
                    'max_stock'          => $item['max_stock'],
                    'price'              => $item['price'],
                    'formatted_price'    => 'Rp ' . number_format($item['price'], 0, ',', '.'),
                    'subtotal'           => $item['subtotal'],
                    'formatted_subtotal' => 'Rp ' . number_format($item['subtotal'], 0, ',', '.'),
                    'detail_url'         => route('produk.detail', $item['product']->slug),
                    'update_url'         => route('cart.update', $item['key']),
                    'remove_url'         => route('cart.remove', $item['key']),
                ];
            })->values(),
        ]);
    }

    public function add(Request $request, $id)
    {
        $request->validate([
            'qty'        => 'nullable|integer|min:1|max:999',
            'variant_id' => 'nullable|integer',
        ]);

        $product = Product::findOrFail($id);
        $cart = session()->get('cart', []);

        $qty = max(1, (int) $request->input('qty', 1));
        $variantId = $request->input('variant_id');

        $price = $product->price;
        $variant = null;

        if ($variantId) {
            $variant = ProductVariant::where('id', $variantId)
                ->where('product_id', $product->id)
                ->first();

            if (!$variant) {
                $msg = 'Varian produk tidak ditemukan untuk produk ini.';
                return $this->respondError($request, $msg, 422);
            }

            $price = $variant->price;
            $key = $id . '_' . $variantId;
        } else {
            $key = (string) $id;
        }

        $maxStock = $variant ? $variant->stock : $product->stock;
        $currentCartQty = isset($cart[$key]) ? (int) $cart[$key]['qty'] : 0;
        $targetQty = $currentCartQty + $qty;

        if ($maxStock <= 0) {
            return $this->respondError($request, 'Maaf, stok barang ini sedang habis.');
        }

        if ($targetQty > $maxStock) {
            $itemTitle = $variant ? "{$product->name} ({$variant->name})" : $product->name;
            $msg = "Stok tidak mencukupi. Sisa stok {$itemTitle} yang tersedia hanya {$maxStock} pcs (sudah ada {$currentCartQty} di keranjang).";
            return $this->respondError($request, $msg);
        }

        // Store ONLY product_id, variant_id (nullable), and qty in session.
        // Price is NEVER trusted from session/browser; always loaded fresh from database.
        if (isset($cart[$key]) && is_array($cart[$key])) {
            $cart[$key]['qty'] = $targetQty;
            unset($cart[$key]['price']);
        } else {
            $cart[$key] = [
                'product_id' => (int) $product->id,
                'variant_id' => $variant ? (int) $variant->id : null,
                'qty'        => $targetQty,
            ];
        }

        session()->put('cart', $cart);

        if ($request->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Produk berhasil ditambahkan ke keranjang!',
                'summary' => $this->summary()->getData(true),
            ]);
        }

        return redirect()->back()->with('success', 'Produk berhasil ditambahkan ke keranjang!');
    }

    public function update(Request $request, $key)
    {
        $request->validate([
            'qty' => 'required|integer|min:0|max:999',
        ]);

        $cart = session()->get('cart', []);
        $qty = (int) $request->input('qty', 1);

        if ($qty < 1) {
            unset($cart[$key]);
        } else {
            if (isset($cart[$key])) {
                $item = $cart[$key];
                $prod = Product::find($item['product_id']);
                $var = !empty($item['variant_id'])
                    ? ProductVariant::where('id', $item['variant_id'])->where('product_id', $item['product_id'])->first()
                    : null;
                $maxStock = $var ? $var->stock : ($prod ? $prod->stock : 0);

                if ($qty > $maxStock) {
                    $msg = "Gagal mengubah jumlah. Sisa stok yang tersedia hanya {$maxStock} pcs.";
                    if ($request->wantsJson()) {
                        return response()->json(['status' => 'error', 'message' => $msg], 422);
                    }
                    return redirect()->route('cart.index')->with('error', $msg);
                }

                $cart[$key]['qty'] = $qty;
            }
        }

        session()->put('cart', $cart);

        if ($request->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Keranjang berhasil diperbarui.',
                'summary' => $this->summary()->getData(true),
            ]);
        }

        return redirect()->route('cart.index')->with('success', 'Keranjang berhasil diperbarui.');
    }

    public function remove(Request $request, $key)
    {
        $cart = session()->get('cart', []);

        if (isset($cart[$key])) {
            unset($cart[$key]);
            session()->put('cart', $cart);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Produk dihapus dari keranjang.',
                'summary' => $this->summary()->getData(true),
            ]);
        }

        return redirect()->route('cart.index')->with('success', 'Produk dihapus dari keranjang.');
    }

    public function clear(Request $request)
    {
        session()->forget('cart');

        if ($request->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Keranjang berhasil dikosongkan.',
                'summary' => $this->summary()->getData(true),
            ]);
        }

        return redirect()->route('cart.index')->with('success', 'Keranjang berhasil dikosongkan.');
    }

    private function buildCartPayload(): array
    {
        $cart = session()->get('cart', []);
        $items = [];
        $total = 0;
        $count = 0;

        foreach ($cart as $key => $data) {
            if (!is_array($data)) {
                continue;
            }

            $product = Product::find($data['product_id'] ?? null);
            if (!$product) {
                continue;
            }

            $variant = null;
            $variantName = null;
            if (!empty($data['variant_id'])) {
                $variant = ProductVariant::where('id', $data['variant_id'])
                    ->where('product_id', $product->id)
                    ->first();
                if ($variant) {
                    $variantName = $variant->name;
                }
            }

            $price = $variant ? $variant->price : $product->price;
            $qty = max(1, (int) ($data['qty'] ?? 1));
            $maxStock = $variant ? $variant->stock : $product->stock;
            $subtotal = $price * $qty;

            $items[] = [
                'key'          => $key,
                'product'      => $product,
                'qty'          => $qty,
                'price'        => $price,
                'subtotal'     => $subtotal,
                'variant_name' => $variantName,
                'max_stock'    => $maxStock,
            ];
            $total += $subtotal;
            $count += $qty;
        }

        return [
            'items' => $items,
            'total' => $total,
            'count' => $count,
        ];
    }

    private function respondError(Request $request, string $message, int $status = 422)
    {
        if ($request->wantsJson()) {
            return response()->json([
                'status'  => 'error',
                'message' => $message,
            ], $status);
        }

        return redirect()->back()->with('error', $message);
    }
}
