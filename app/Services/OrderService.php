<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderService
{
    /**
     * Authoritative shipping rates keyed by shipping method name.
     * Prevents client-side tampering of shipping cost.
     */
    public const SHIPPING_RATES = [
        'Ambil di Tempat' => 0,
        'JNE Reguler'     => 15000,
        'J&T Express'     => 18000,
        'SiCepat'         => 20000,
    ];

    public const ALLOWED_PAYMENT_METHODS = [
        'QRIS',
        'Transfer Bank BCA',
        'Transfer Bank BSI',
        'Transfer Bank Seabank',
        'E-Wallet',
        'COD',
    ];

    public function processCheckout(array $data, array $cart)
    {
        if (empty($cart)) {
            throw new \Exception('Keranjang belanja masih kosong.');
        }

        // Velocity Check (Fraud Risk Scoring)
        if (auth()->check()) {
            $recentOrdersCount = Order::where('user_id', auth()->id())
                ->where('created_at', '>=', now()->subMinutes(10))
                ->count();

            if ($recentOrdersCount >= 3) {
                throw new \Exception('Sistem mendeteksi aktivitas tidak wajar (Terlalu banyak pesanan dalam 10 menit). Silakan coba lagi nanti.');
            }
        }

        // Derive shipping method and authoritative cost on server
        $rawShipping = trim((string) ($data['shipping_method'] ?? 'Ambil di Tempat|0'));
        $shippingMethod = trim(explode('|', $rawShipping)[0]);
        if (!array_key_exists($shippingMethod, self::SHIPPING_RATES)) {
            throw new \Exception('Metode pengiriman tidak valid.');
        }
        $shippingCost = self::SHIPPING_RATES[$shippingMethod];

        // Validate payment method
        $paymentMethod = trim((string) ($data['payment'] ?? ''));
        if (!in_array($paymentMethod, self::ALLOWED_PAYMENT_METHODS, true)) {
            throw new \Exception('Metode pembayaran tidak valid.');
        }

        DB::beginTransaction();
        try {
            $orderNumber = $this->generateUniqueOrderNumber();
            $itemsSubtotal = 0;

            $order = Order::create([
                'order_number'     => $orderNumber,
                'user_id'          => auth()->check() ? auth()->id() : null,
                'customer_name'    => trim((string) $data['name']),
                'customer_email'   => trim((string) $data['email']),
                'customer_phone'   => trim((string) $data['phone']),
                'customer_address' => trim((string) $data['address']),
                'payment_method'   => $paymentMethod,
                'total_amount'     => 0,
                'status'           => 'pending',
                'shipping_method'  => $shippingMethod,
                'shipping_cost'    => $shippingCost,
            ]);

            foreach ($cart as $key => $item) {
                if (is_array($item)) {
                    $productId = (int) ($item['product_id'] ?? 0);
                    $qty = (int) ($item['qty'] ?? 0);
                    $variantId = !empty($item['variant_id']) ? (int) $item['variant_id'] : null;
                } else {
                    $productId = (int) $key;
                    $qty = (int) $item;
                    $variantId = null;
                }

                if ($qty < 1) {
                    throw new \Exception('Jumlah produk dalam keranjang tidak valid.');
                }

                $product = Product::findOrFail($productId);
                $variant = null;
                if ($variantId) {
                    $variant = ProductVariant::where('id', $variantId)
                        ->where('product_id', $product->id)
                        ->first();
                    if (!$variant) {
                        throw new \Exception("Varian produk untuk {$product->name} tidak valid.");
                    }
                }

                // Always use authoritative DB price
                $price = (int) ($variant ? $variant->price : $product->price);
                $productNameSnapshot = $product->name . ($variant ? ' (' . $variant->name . ')' : '');

                $subtotal = $price * $qty;
                $itemsSubtotal += $subtotal;

                // Optimistic Locking stock decrement
                if ($variant) {
                    $affected = ProductVariant::where('id', $variant->id)
                        ->where('stock', '>=', $qty)
                        ->decrement('stock', $qty);
                    if ($affected === 0) {
                        throw new \Exception("Stok varian {$variant->name} untuk {$product->name} habis atau tidak mencukupi. Silakan coba lagi.");
                    }
                } else {
                    $affected = Product::where('id', $product->id)
                        ->where('stock', '>=', $qty)
                        ->decrement('stock', $qty);
                    if ($affected === 0) {
                        throw new \Exception("Stok {$product->name} habis atau tidak mencukupi. Silakan coba lagi.");
                    }
                }

                OrderItem::create([
                    'order_id'              => $order->id,
                    'product_id'            => $product->id,
                    'variant_id'            => $variantId,
                    'qty'                   => $qty,
                    'price'                 => $price,
                    'product_name_snapshot' => $productNameSnapshot,
                    'price_snapshot'        => $price,
                ]);
            }

            // Calculate authoritative total + voucher discount
            $couponCode = strtoupper(trim((string) ($data['coupon'] ?? '')));
            $discount = 0;
            if ($couponCode === 'PARTKU10') {
                $discount = (int) round($itemsSubtotal * 0.10);
            }

            $totalAmount = max(0, ($itemsSubtotal - $discount) + $shippingCost);
            $order->update(['total_amount' => $totalAmount]);

            // Outbox event (Dual-Write Solution)
            DB::table('outbox_events')->insert([
                'event_type' => 'order.created',
                'payload'    => json_encode([
                    'order_id'     => $order->id,
                    'order_number' => $orderNumber,
                    'total_amount' => $totalAmount,
                ]),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::commit();

            ActivityLog::create([
                'user_id'     => auth()->check() ? auth()->id() : null,
                'action'      => 'CHECKOUT',
                'description' => 'Melakukan pemesanan ' . $orderNumber . ' (Rp ' . number_format($totalAmount, 0, ',', '.') . ')',
                'ip_address'  => request()->ip(),
            ]);

            return $order;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Atomically restore stock for all items in an order when cancelled or returned.
     */
    public static function restoreStock(Order $order): void
    {
        $order->loadMissing('items');

        foreach ($order->items as $item) {
            $qty = max(0, (int) $item->qty);
            if ($qty <= 0) {
                continue;
            }

            if ($item->variant_id) {
                ProductVariant::where('id', $item->variant_id)->increment('stock', $qty);
            } else {
                Product::where('id', $item->product_id)->increment('stock', $qty);
            }
        }
    }

    private function generateUniqueOrderNumber(): string
    {
        do {
            $candidate = 'PK-' . date('Ymd') . '-' . strtoupper(Str::random(4)) . random_int(10, 99);
        } while (Order::where('order_number', $candidate)->exists());

        return $candidate;
    }
}
