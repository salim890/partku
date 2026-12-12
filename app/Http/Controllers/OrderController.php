<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;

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
            'phone.regex' => 'Nomor WhatsApp hanya boleh berisi angka, spasi, + atau -.',
            'terms.accepted' => 'Anda harus menyetujui Kebijakan Privasi dan Syarat & Ketentuan.',
        ]);

        $cart = session()->get('cart', []);
        if (empty($cart)) {
            return redirect()->route('cart.index')->with('error', 'Keranjang belanja Anda kosong.');
        }

        try {
            $order = $orderService->processCheckout($request->all(), $cart);
            session()->forget('cart');

            // Record order ownership in session for guest checkout invoice & proof access
            $ownedOrders = session()->get('owned_order_ids', []);
            if (!in_array($order->id, $ownedOrders, true)) {
                $ownedOrders[] = $order->id;
                session()->put('owned_order_ids', $ownedOrders);
            }

            return redirect()->route('order.success', $order->id)
                ->with('success', 'Pesanan #' . $order->order_number . ' berhasil dibuat!');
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

    public function trackForm()
    {
        return view('lacak-pesanan');
    }

    public function trackResult(Request $request)
    {
        $request->validate([
            'order_number' => 'required|string|max:60',
            'email'        => 'required|email|max:150',
        ]);

        $order = Order::with('items.product')
            ->where('order_number', trim($request->order_number))
            ->where('customer_email', trim($request->email))
            ->first();

        if (!$order) {
            return back()->withInput()->with('error', 'Nomor order atau Email tidak ditemukan. Silakan periksa kembali.');
        }

        return view('lacak-pesanan', compact('order'));
    }

    public function uploadPaymentProof(Request $request, $id)
    {
        $request->validate([
            'payment_proof' => 'required|image|mimes:jpeg,png,jpg,webp|max:3072',
        ], [
            'payment_proof.required' => 'Silakan pilih file bukti transfer.',
            'payment_proof.image'    => 'File bukti transfer harus berupa gambar.',
            'payment_proof.mimes'    => 'Format gambar yang didukung: JPG, PNG, WEBP.',
            'payment_proof.max'      => 'Ukuran gambar maksimal 3MB.',
        ]);

        $order = Order::findOrFail($id);
        $this->authorizeOrderAccess($order);

        if ($request->hasFile('payment_proof')) {
            $file = $request->file('payment_proof');
            $filename = 'proof_' . preg_replace('/[^A-Za-z0-9\-]/', '', $order->order_number) . '_' . time() . '.' . $file->getClientOriginalExtension();
            $path = $file->storeAs('payment_proofs', $filename, 'public');

            $order->update([
                'payment_proof' => $path,
            ]);

            ActivityLog::create([
                'user_id'     => auth()->id(),
                'action'      => 'PAYMENT_PROOF_UPLOADED',
                'description' => 'Bukti pembayaran diunggah untuk order ' . $order->order_number,
                'ip_address'  => $request->ip(),
            ]);

            return back()->with('success', 'Bukti pembayaran berhasil diunggah! Admin akan segera memverifikasi pembayaran Anda.');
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

        abort(404, 'File bukti transfer tidak ditemukan di server.');
    }

    public function showOrderProof($id)
    {
        $order = Order::findOrFail($id);
        $this->authorizeOrderAccess($order);

        if (!$order->payment_proof) {
            abort(404, 'Pesanan ini belum memiliki bukti transfer.');
        }

        $filename = basename($order->payment_proof);
        return $this->viewProof($filename);
    }

    private function authorizeOrderAccess(Order $order): void
    {
        if (auth()->check()) {
            if (auth()->user()->role === 'admin') {
                return;
            }
            if ($order->user_id && $order->user_id === auth()->id()) {
                return;
            }
            if (!$order->user_id && in_array($order->id, session('owned_order_ids', []), true)) {
                return;
            }
            abort(403, 'Akses ditolak.');
        }

        // Guest access allowed only if created in current session
        if (!$order->user_id && in_array($order->id, session('owned_order_ids', []), true)) {
            return;
        }

        abort(403, 'Akses ditolak. Silakan login atau lacak pesanan Anda melalui halaman Lacak Pesanan.');
    }
}
