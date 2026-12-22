<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\ActivityLog;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderController extends Controller
{
    public function index()
    {
        $cart = session()->get('cart', []);
        if (empty($cart)) {
            return redirect()->route('cart.index')->with('error', 'Keranjang kosong. Silakan pilih produk terlebih dahulu.');
        }

        return view('checkout');
    }

    public function process(Request $request, OrderService $orderService)
    {
        $request->validate([
            'name'            => 'required|string|min:3|max:120',
            'email'           => 'required|email|max:150',
            'phone'           => ['required', 'string', 'min:10', 'max:20', 'regex:/^[0-9+\-\s]+$/'],
            'address'         => 'required|string|min:10|max:500',
            'shipping_method' => 'required|string',
            'payment'         => 'required|string',
            'coupon'          => 'nullable|string|max:50',
            'notes'           => 'nullable|string|max:500',
            'terms'           => 'accepted',
        ], [
            'phone.regex'    => 'Nomor WhatsApp hanya boleh berisi angka, spasi, + atau -.',
            'terms.accepted' => 'Anda harus menyetujui Kebijakan Privasi dan Syarat & Ketentuan.',
        ]);

        $cart = session()->get('cart', []);
        if (empty($cart)) {
            return redirect()->route('cart.index')->with('error', 'Keranjang belanja Anda kosong.');
        }

        try {
            $order = $orderService->processCheckout($request->all(), $cart);
            session()->forget('cart');

            $ownedOrders = session()->get('owned_order_ids', []);
            if (!in_array($order->id, $ownedOrders, true)) {
                $ownedOrders[] = $order->id;
                session()->put('owned_order_ids', $ownedOrders);
            }

            return redirect()->route('order.success', ['id' => $order->id, 'token' => $order->access_token])
                ->with('success', 'Pesanan #' . $order->order_number . ' berhasil dibuat! Stok produk telah diamankan.');
        } catch (\Exception $e) {
            return back()->withInput()->with('error', 'Gagal memproses pesanan: ' . $e->getMessage());
        }
    }

    public function success($id)
    {
        $order = Order::with('items.product')->findOrFail($id);
        $this->authorizeOrderAccess($order);

        return view('order-sukses', compact('order'));
    }

    /**
     * Halaman Lacak Pesanan ala Shopee/Tokopedia (Satu Search Bar + Tab Status).
     */
    public function trackForm(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $tab = strtolower(trim((string) $request->query('status', 'all')));

        // Jika user login, otomatis tampilkan seluruh pesanan miliknya + filter
        if (auth()->check() && auth()->user()->role === 'customer') {
            $baseQuery = Order::with('items.product')->where('user_id', auth()->id());
            $allOrders = $baseQuery->orderBy('created_at', 'desc')->get();
        } else {
            // Guest: tampilkan pesanan yang dibuat di sesi ini, atau hasil pencarian spesifik
            $ownedIds = session()->get('owned_order_ids', []);
            if ($search !== '') {
                $needle = mb_strtolower($search);
                $allOrders = Order::with('items.product')
                    ->where(function ($q) use ($needle) {
                        $q->whereRaw('LOWER(order_number) LIKE ?', ['%' . $needle . '%'])
                          ->orWhereRaw('LOWER(customer_email) = ?', [$needle])
                          ->orWhereHas('items', function ($iq) use ($needle) {
                              $iq->whereRaw('LOWER(product_name_snapshot) LIKE ?', ['%' . $needle . '%']);
                          });
                    })
                    ->orderBy('created_at', 'desc')
                    ->get();
            } elseif (!empty($ownedIds)) {
                $allOrders = Order::with('items.product')
                    ->whereIn('id', $ownedIds)
                    ->orderBy('created_at', 'desc')
                    ->get();
            } else {
                $allOrders = collect();
            }
        }

        // Hitung counter tab status
        $tabCounts = self::computeTabCounts($allOrders);

        // Filter search & status tab
        $orders = self::filterOrdersCollection($allOrders, $search, $tab);

        return view('lacak-pesanan', [
            'orders'    => $orders,
            'tabCounts' => $tabCounts,
            'activeTab' => $tab,
            'search'    => $search,
            'isGuest'   => !auth()->check(),
        ]);
    }

    public function trackResult(Request $request)
    {
        $search = trim((string) ($request->input('search') ?: $request->input('order_number') ?: $request->input('email')));
        return redirect()->route('order.track', array_filter([
            'search' => $search,
            'status' => $request->input('status', 'all'),
        ]));
    }

    public static function computeTabCounts($orders): array
    {
        $counts = [
            'all'       => $orders->count(),
            'pending'   => 0,
            'packed'    => 0,
            'shipped'   => 0,
            'completed' => 0,
            'returned'  => 0,
            'cancelled' => 0,
        ];

        foreach ($orders as $order) {
            $norm = OrderStatus::normalize((string) $order->status)->value;
            if ($norm === 'paid' || $norm === 'packed') {
                $counts['packed']++;
            } elseif (isset($counts[$norm])) {
                $counts[$norm]++;
            }
        }

        return $counts;
    }

    public static function filterOrdersCollection($orders, string $search, string $tab)
    {
        $filtered = $orders;

        if ($search !== '') {
            $needle = mb_strtolower($search);
            $filtered = $filtered->filter(function ($order) use ($needle) {
                if (str_contains(mb_strtolower($order->order_number ?? ''), $needle)) return true;
                if (str_contains(mb_strtolower($order->customer_email ?? ''), $needle)) return true;
                if (str_contains(mb_strtolower($order->customer_name ?? ''), $needle)) return true;
                if (str_contains(mb_strtolower($order->tracking_number ?? ''), $needle)) return true;
                foreach ($order->items as $it) {
                    $name = $it->product_name_snapshot ?? ($it->product->name ?? '');
                    if (str_contains(mb_strtolower($name), $needle)) return true;
                }
                return false;
            });
        }

        if ($tab && $tab !== 'all') {
            $filtered = $filtered->filter(function ($order) use ($tab) {
                $norm = OrderStatus::normalize((string) $order->status)->value;
                if ($tab === 'packed') {
                    return in_array($norm, ['paid', 'packed'], true);
                }
                return $norm === $tab;
            });
        }

        return $filtered->values();
    }

    public function uploadPaymentProof(Request $request, $id)
    {
        $request->validate([
            'payment_proof' => 'required|image|mimes:jpg,jpeg,png,webp|max:2048',
        ], [
            'payment_proof.required' => 'Silakan pilih file foto bukti transfer.',
            'payment_proof.image'    => 'File bukti transfer harus berupa gambar valid.',
            'payment_proof.mimes'    => 'Format gambar yang didukung: JPG, JPEG, PNG, WEBP.',
            'payment_proof.max'      => 'Ukuran gambar maksimal 2MB.',
        ]);

        $order = Order::findOrFail($id);
        $this->authorizeOrderAccess($order);

        if ($request->hasFile('payment_proof')) {
            $file = $request->file('payment_proof');
            $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                $ext = 'jpg';
            }

            $mime = $file->getMimeType() ?: 'image/jpeg';
            $dataUri = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($file->getRealPath()));

            $targetDir = public_path('uploads/payments');
            if (!is_dir($targetDir)) {
                mkdir($targetDir, 0775, true);
            }

            $safeOrder = preg_replace('/[^A-Za-z0-9\-]/', '', $order->order_number) ?: $order->id;
            $filename = 'proof_' . $safeOrder . '_' . time() . '_' . Str::lower(Str::random(4)) . '.' . $ext;
            $file->move($targetDir, $filename);

            $order->update([
                'payment_proof'      => 'uploads/payments/' . $filename,
                'payment_proof_data' => $dataUri,
            ]);

            try {
                ActivityLog::create([
                    'user_id'     => auth()->id(),
                    'action'      => 'PAYMENT_PROOF_UPLOADED',
                    'description' => 'Bukti pembayaran diunggah untuk order ' . $order->order_number,
                    'ip_address'  => $request->ip(),
                ]);
            } catch (\Throwable $e) {}

            return back()->with('success', 'Bukti transfer berhasil diunggah! Admin akan segera memverifikasi pembayaran Anda.');
        }

        return back()->with('error', 'Gagal mengunggah file bukti pembayaran.');
    }

    public function viewProof($filename)
    {
        $cleanName = basename($filename);
        $order = Order::where('payment_proof', 'like', '%' . $cleanName)->first();
        if ($order) {
            $this->authorizeOrderAccess($order);
        } elseif (!auth()->check() || auth()->user()->role !== 'admin') {
            abort(403, 'Akses ditolak.');
        }

        $candidates = [
            public_path('uploads/payments/' . $cleanName),
            storage_path('app/public/payment_proofs/' . $cleanName),
            storage_path('app/payment_proofs/' . $cleanName),
            public_path('storage/payment_proofs/' . $cleanName),
        ];

        foreach ($candidates as $filePath) {
            if (file_exists($filePath)) {
                $mime = mime_content_type($filePath) ?: 'image/jpeg';
                return response()->file($filePath, [
                    'Content-Type'        => $mime,
                    'Content-Disposition' => 'inline; filename="' . $cleanName . '"',
                ]);
            }
        }

        // Anti-hilang fallback untuk Wasmer Edge: decode Base64 dari database Supabase
        if ($order && !empty($order->payment_proof_data) && preg_match('/^data:(image\/[a-zA-Z0-9.+-]+);base64,(.+)$/', $order->payment_proof_data, $matches)) {
            $binary = base64_decode($matches[2]);
            return response($binary, 200, [
                'Content-Type'        => $matches[1],
                'Content-Disposition' => 'inline; filename="' . $cleanName . '"',
                'Cache-Control'       => 'public, max-age=86400',
            ]);
        }

        abort(404, 'File bukti transfer tidak ditemukan di server.');
    }

    public function showOrderProof($id)
    {
        $order = Order::findOrFail($id);
        $this->authorizeOrderAccess($order);

        if (!$order->hasPaymentProof()) {
            abort(404, 'Pesanan ini belum memiliki bukti transfer.');
        }

        if (!empty($order->payment_proof_data) && preg_match('/^data:(image\/[a-zA-Z0-9.+-]+);base64,(.+)$/', $order->payment_proof_data, $matches)) {
            $filename = $order->payment_proof ? basename($order->payment_proof) : 'proof_' . $order->order_number . '.jpg';
            return response(base64_decode($matches[2]), 200, [
                'Content-Type'        => $matches[1],
                'Content-Disposition' => 'inline; filename="' . $filename . '"',
                'Cache-Control'       => 'public, max-age=86400',
            ]);
        }

        return $this->viewProof(basename($order->payment_proof));
    }

    public function confirmReceived($id)
    {
        $order = Order::with('items')->findOrFail($id);
        $this->authorizeOrderAccess($order);

        $current = OrderStatus::normalize((string) $order->status);
        if ($current !== OrderStatus::SHIPPED) {
            return back()->with('error', 'Pesanan hanya dapat dikonfirmasi diterima saat status sedang Dikirim.');
        }

        $order->update([
            'status'       => 'completed',
            'completed_at' => now(),
        ]);

        try {
            if (\Schema::hasTable('order_status_logs')) {
                DB::table('order_status_logs')->insert([
                    'order_id'    => $order->id,
                    'from_status' => $current->value,
                    'to_status'   => 'completed',
                    'user_id'     => auth()->id(),
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ]);
            }
            ActivityLog::create([
                'user_id'     => auth()->id(),
                'action'      => 'ORDER_RECEIVED',
                'description' => 'Pembeli mengonfirmasi pesanan ' . $order->order_number . ' telah diterima.',
                'ip_address'  => request()->ip(),
            ]);
        } catch (\Throwable $e) {}

        return back()->with('success', 'Terima kasih! Pesanan ' . $order->order_number . ' telah dikonfirmasi Selesai. Silakan beri ulasan produk!');
    }

    public function requestReturn(Request $request, $id)
    {
        $request->validate([
            'return_reason' => 'required|string|min:5|max:500',
        ], [
            'return_reason.required' => 'Mohon jelaskan alasan pengembalian barang.',
            'return_reason.min'      => 'Alasan pengembalian minimal 5 karakter.',
        ]);

        $order = Order::with('items')->findOrFail($id);
        $this->authorizeOrderAccess($order);

        $current = OrderStatus::normalize((string) $order->status);
        if (!in_array($current, [OrderStatus::SHIPPED, OrderStatus::COMPLETED], true)) {
            return back()->with('error', 'Pengembalian hanya dapat diajukan untuk pesanan yang sudah Dikirim atau Selesai.');
        }

        DB::transaction(function () use ($order, $request, $current) {
            OrderService::restoreStock($order);
            $order->update([
                'status'        => 'returned',
                'return_reason' => trim($request->return_reason),
                'returned_at'   => now(),
            ]);

            if (\Schema::hasTable('order_status_logs')) {
                DB::table('order_status_logs')->insert([
                    'order_id'    => $order->id,
                    'from_status' => $current->value,
                    'to_status'   => 'returned',
                    'user_id'     => auth()->id(),
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ]);
            }
        });

        try {
            ActivityLog::create([
                'user_id'     => auth()->id(),
                'action'      => 'ORDER_RETURN',
                'description' => 'Pengajuan pengembalian order ' . $order->order_number . ': ' . trim($request->return_reason),
                'ip_address'  => $request->ip(),
            ]);
        } catch (\Throwable $e) {}

        return back()->with('success', 'Pengajuan pengembalian pesanan ' . $order->order_number . ' berhasil diproses. Stok produk telah dikembalikan.');
    }

    public function cancelOrder($id)
    {
        $order = Order::with('items')->findOrFail($id);
        $this->authorizeOrderAccess($order);

        $current = OrderStatus::normalize((string) $order->status);
        if ($current !== OrderStatus::PENDING) {
            return back()->with('error', 'Pesanan hanya dapat dibatalkan sendiri saat masih Belum Bayar.');
        }

        DB::transaction(function () use ($order, $current) {
            OrderService::restoreStock($order);
            $order->update([
                'status'       => 'cancelled',
                'cancelled_at' => now(),
            ]);

            if (\Schema::hasTable('order_status_logs')) {
                DB::table('order_status_logs')->insert([
                    'order_id'    => $order->id,
                    'from_status' => $current->value,
                    'to_status'   => 'cancelled',
                    'user_id'     => auth()->id(),
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ]);
            }
        });

        try {
            ActivityLog::create([
                'user_id'     => auth()->id(),
                'action'      => 'ORDER_CANCELLED',
                'description' => 'Pembeli membatalkan order ' . $order->order_number . ' (stok dikembalikan).',
                'ip_address'  => request()->ip(),
            ]);
        } catch (\Throwable $e) {}

        return back()->with('success', 'Pesanan ' . $order->order_number . ' berhasil dibatalkan dan stok produk telah dikembalikan.');
    }

    private function authorizeOrderAccess(Order $order): void
    {
        // 1. Valid signed access token (64-char random hex) closes IDOR for invoice & proof links
        $providedToken = (string) request()->query('token', '');
        if ($providedToken !== '' && !empty($order->access_token) && hash_equals($order->access_token, $providedToken)) {
            return;
        }

        // 2. Authenticated admin or explicit order owner
        if (auth()->check()) {
            if (auth()->user()->role === 'admin') {
                return;
            }
            if ($order->user_id && (int) $order->user_id === (int) auth()->id()) {
                return;
            }
            if (!$order->user_id && in_array($order->id, session('owned_order_ids', []), true)) {
                return;
            }
            abort(403, 'Akses ditolak. Anda tidak memiliki izin melihat pesanan ini.');
        }

        // 3. Guest session ownership (only for orders created inside the same browser session)
        if (!$order->user_id && in_array($order->id, session('owned_order_ids', []), true)) {
            return;
        }

        abort(403, 'Akses ditolak. Silakan login atau gunakan tautan akses resmi dari halaman Lacak Pesanan.');
    }
}
