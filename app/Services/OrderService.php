<?php

namespace App\Services;

use App\Enums\OrderStatus;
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

    public function processCheckout(array $data, array $cart): Order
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

        // Always compute shipping method & cost strictly from authoritative server table.
        // Client-supplied cost values (e.g. "|0" tampering or hidden shipping_cost fields) are completely ignored.
        $rawShipping = trim((string) ($data['shipping_method'] ?? ''));
        $shippingMethod = trim(explode('|', $rawShipping)[0]);
        if (!array_key_exists($shippingMethod, self::SHIPPING_RATES)) {
            throw new \Exception('Metode pengiriman tidak valid.');
        }
        $shippingCost = (int) self::SHIPPING_RATES[$shippingMethod];

        // Validate payment method
        $paymentMethod = trim((string) ($data['payment'] ?? ''));
        if (!in_array($paymentMethod, self::ALLOWED_PAYMENT_METHODS, true)) {
            throw new \Exception('Metode pembayaran tidak valid.');
        }

        // Normalize cart items cleanly (separate product_id and variant_id; never trust client prices)
        $normalizedCart = $this->normalizeCartItems($cart);
        if (empty($normalizedCart)) {
            throw new \Exception('Tidak ada item valid di dalam keranjang belanja.');
        }

        $order = DB::transaction(function () use ($data, $normalizedCart, $shippingMethod, $shippingCost, $paymentMethod) {
            $orderNumber = $this->generateUniqueOrderNumber();
            $itemsSubtotal = 0;

            $order = Order::create([
                'order_number'     => $orderNumber,
                'access_token'     => bin2hex(random_bytes(32)),
                'user_id'          => auth()->check() ? auth()->id() : null,
                'customer_name'    => trim((string) $data['name']),
                'customer_email'   => trim((string) $data['email']),
                'customer_phone'   => trim((string) $data['phone']),
                'customer_address' => trim((string) $data['address']),
                'payment_method'   => $paymentMethod,
                'total_amount'     => 0,
                'status'           => OrderStatus::PENDING->value,
                'shipping_method'  => $shippingMethod,
                'courier_name'     => $shippingMethod,
                'shipping_cost'    => $shippingCost,
            ]);

            foreach ($normalizedCart as $item) {
                $productId = $item['product_id'];
                $variantId = $item['variant_id'];
                $qty = $item['qty'];

                // Row-level pessimistic lock prevents overselling & race conditions
                $product = Product::where('id', $productId)->lockForUpdate()->first();
                if (!$product) {
                    throw new \Exception('Salah satu produk dalam keranjang sudah tidak tersedia.');
                }

                $variant = null;
                if ($variantId !== null) {
                    $variant = ProductVariant::where('id', $variantId)
                        ->where('product_id', $product->id)
                        ->lockForUpdate()
                        ->first();
                    if (!$variant) {
                        throw new \Exception("Varian produk untuk {$product->name} tidak valid.");
                    }

                    if ((int) $variant->stock < $qty) {
                        throw new \Exception("Stok varian {$variant->name} untuk {$product->name} tidak mencukupi (tersisa {$variant->stock} pcs).");
                    }

                    $variant->decrement('stock', $qty);
                } else {
                    if ((int) $product->stock < $qty) {
                        throw new \Exception("Stok {$product->name} tidak mencukupi (tersisa {$product->stock} pcs).");
                    }

                    $product->decrement('stock', $qty);
                }

                // Always use authoritative DB price
                $price = (int) ($variant ? $variant->price : $product->price);
                $productNameSnapshot = $product->name . ($variant ? ' (' . $variant->name . ')' : '');
                $itemsSubtotal += ($price * $qty);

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

            // Server-side voucher discount calculation
            $couponCode = strtoupper(trim((string) ($data['coupon'] ?? '')));
            $discount = 0;
            if ($couponCode === 'PARTKU10') {
                $discount = (int) round($itemsSubtotal * 0.10);
            }

            $totalAmount = max(0, ($itemsSubtotal - $discount) + $shippingCost);
            $order->update(['total_amount' => $totalAmount]);

            // Outbox event (Dual-Write pattern)
            if (\Schema::hasTable('outbox_events')) {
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
            }

            return $order;
        });

        try {
            ActivityLog::create([
                'user_id'     => auth()->check() ? auth()->id() : null,
                'action'      => 'CHECKOUT',
                'description' => 'Melakukan pemesanan ' . $order->order_number . ' (Rp ' . number_format($order->total_amount, 0, ',', '.') . ')',
                'ip_address'  => request()->ip(),
            ]);
        } catch (\Throwable $e) {}

        return $order;
    }

    /**
     * Normalize cart entries into consistent structure: product_id, variant_id (nullable), qty.
     *
     * @return list<array{product_id: int, variant_id: ?int, qty: int}>
     */
    public function normalizeCartItems(array $cart): array
    {
        $items = [];
        foreach ($cart as $key => $entry) {
            if (is_array($entry)) {
                $productId = (int) ($entry['product_id'] ?? 0);
                $variantId = !empty($entry['variant_id']) ? (int) $entry['variant_id'] : null;
                $qty = (int) ($entry['qty'] ?? 0);
            } else {
                $parts = explode('_', (string) $key);
                $productId = (int) $parts[0];
                $variantId = isset($parts[1]) && is_numeric($parts[1]) ? (int) $parts[1] : null;
                $qty = (int) $entry;
            }

            if ($productId <= 0 || $qty < 1) {
                throw new \Exception('Struktur data atau jumlah produk dalam keranjang tidak valid.');
            }

            // Merge duplicates safely by product_id + variant_id
            $bucketKey = $productId . '_' . ($variantId ?? '0');
            if (isset($items[$bucketKey])) {
                $items[$bucketKey]['qty'] += $qty;
            } else {
                $items[$bucketKey] = [
                    'product_id' => $productId,
                    'variant_id' => $variantId,
                    'qty'        => $qty,
                ];
            }
        }

        return array_values($items);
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
