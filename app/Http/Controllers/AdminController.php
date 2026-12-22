<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Models\ActivityLog;
use App\Models\ChatMessage;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Enums\OrderStatus;

class AdminController extends Controller
{
        public function index()
    {
        if (auth()->user()->role !== 'admin') abort(403);

        // 1. Data Pesanan Terbaru (5 Transaksi Terakhir untuk ringkasan cepat)
        $orders = Order::with('user')->orderBy('created_at', 'desc')->take(5)->get();
        
        // 2. Metrik Bisnis Utama (Agregasi langsung di database SQL — anti beban memori)
        $soldStatuses = OrderStatus::soldValues();
        $totalRevenue = (int) Order::whereIn('status', $soldStatuses)->sum('total_amount');
        $totalOrders = (int) Order::whereIn('status', $soldStatuses)->count();
        $aov = $totalOrders > 0 ? $totalRevenue / $totalOrders : 0;

        $pendingOrders = (int) Order::where('status', OrderStatus::PENDING->value)->count();
        $totalCustomers = (int) User::where('role', 'customer')->count();
        $totalProducts = (int) Product::count();
        $totalItemsSold = (int) OrderItem::whereHas('order', function ($q) use ($soldStatuses) {
            $q->whereIn('status', $soldStatuses);
        })->sum('qty');

        // 3. Data Grafik Visual (100% Data Riil PartKu)
        // A. Rekap 7 Bulan Terakhir: Penjualan vs Pengadaan Stok / HPP
        $monthNames = [];
        $monthlyJual = [];
        $monthlyBeli = [];
        $monthlyTxCount = [];

        $indonesianMonths = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
            7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
        ];

        for ($i = 6; $i >= 0; $i--) {
            $monthDate = now()->subMonths($i);
            $monthNames[] = $indonesianMonths[$monthDate->month] . ' ' . $monthDate->format('y');

            $dbSales = Order::whereYear('created_at', $monthDate->year)
                ->whereMonth('created_at', $monthDate->month)
                ->whereIn('status', ['paid', 'packed', 'shipped', 'completed', 'dikirim', 'selesai'])
                ->sum('total_amount');

            $dbTx = Order::whereYear('created_at', $monthDate->year)
                ->whereMonth('created_at', $monthDate->month)
                ->count();

            $valJual = round($dbSales / 1000000, 2);
            $valBeli = round(($dbSales * 0.65) / 1000000, 2); // Estimasi modal stok (HPP) ~65%

            $monthlyJual[] = $valJual;
            $monthlyBeli[] = $valBeli;
            $monthlyTxCount[] = $dbTx;
        }

        // B. Penjualan Berdasarkan Kategori Suku Cadang PartKu (Data Riil)
        $categories = ['Mesin', 'CVT', 'Pengereman', 'Kelistrikan'];
        $categoryRevenue = [];
        $categoryQty = [];

        foreach ($categories as $cat) {
            $catSales = OrderItem::whereHas('product', function($q) use ($cat) {
                    $q->where('category', $cat);
                })
                ->whereHas('order', function($q) {
                    $q->whereIn('status', ['paid', 'packed', 'shipped', 'completed', 'dikirim', 'selesai']);
                })
                ->sum(\DB::raw('qty * price'));

            $catUnits = OrderItem::whereHas('product', function($q) use ($cat) {
                    $q->where('category', $cat);
                })
                ->whereHas('order', function($q) {
                    $q->whereIn('status', ['paid', 'packed', 'shipped', 'completed', 'dikirim', 'selesai']);
                })
                ->sum('qty');

            $categoryRevenue[] = round($catSales / 1000000, 2);
            $categoryQty[] = (int) $catUnits;
        }

        // C. Kas Penjualan & Laba Rugi Riil
        $realHpp = round($totalRevenue * 0.65);
        $labaKotor = $totalRevenue - $realHpp;

        $kasPenjualan = [
            'saldo_awal'      => 10000000,
            'penyesuaian_kas' => 0,
            'kas_transfer'    => 0,
            'pengeluaran'     => $realHpp,
            'pendapatan'      => $totalRevenue,
            'saldo_akhir'     => 10000000 + $totalRevenue - $realHpp,
        ];

        $labaRugi = [
            'penjualan'                   => $totalRevenue,
            'hpp'                         => $realHpp,
            'laba_kotor'                  => $labaKotor,
            'pengeluaran_operasional'     => 0,
            'pengeluaran_non_operasional' => 0,
            'laba_operasi'                => $labaKotor,
            'pendapatan_lainnya'          => 0,
            'pengeluaran_lainnya'         => 0,
            'laba_bersih'                 => $labaKotor,
        ];

        $inventory = AdminProductController::buildInventoryAnalytics();
        $unreadChats = ChatMessage::whereHas('sender', function ($q) {
            $q->where('role', '!=', 'admin');
        })->where('is_read', false)->count();

        return view('admin.dashboard', compact(
            'orders', 'totalRevenue', 'totalOrders', 'aov',
            'pendingOrders', 'totalCustomers', 'totalProducts', 'totalItemsSold',
            'monthNames', 'monthlyJual', 'monthlyBeli', 'monthlyTxCount',
            'categories', 'categoryRevenue', 'categoryQty',
            'kasPenjualan', 'labaRugi', 'inventory', 'unreadChats'
        ));
    }

    // ==========================================
    // MENU 3: PENJUALAN / TRANSAKSI LENGKAP
    // ==========================================
    public function orders(Request $request)
    {
        if (auth()->user()->role !== 'admin') abort(403);

        $query = Order::with(['items.product', 'user']);

        // Filter Pencarian (case-insensitive untuk PostgreSQL Supabase)
        if ($request->filled('search')) {
            $search = mb_strtolower(trim($request->search));
            $query->where(function ($q) use ($search) {
                $q->whereRaw('LOWER(order_number) LIKE ?', ["%{$search}%"])
                  ->orWhereRaw('LOWER(customer_name) LIKE ?', ["%{$search}%"])
                  ->orWhereRaw('LOWER(customer_email) LIKE ?', ["%{$search}%"])
                  ->orWhereRaw('LOWER(customer_phone) LIKE ?', ["%{$search}%"])
                  ->orWhereRaw('LOWER(COALESCE(tracking_number, \'\')) LIKE ?', ["%{$search}%"])
                  ->orWhereRaw('LOWER(COALESCE(courier_name, \'\')) LIKE ?', ["%{$search}%"]);
            });
        }

        // Filter Status Pesanan
        if ($request->filled('status') && $request->status !== 'all') {
            if ($request->status === 'shipped') {
                $query->whereIn('status', ['shipped', 'dikirim']);
            } elseif ($request->status === 'completed') {
                $query->whereIn('status', ['completed', 'selesai']);
            } else {
                $query->where('status', $request->status);
            }
        }

        // Filter Tanggal
        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('created_at', [$request->start_date . ' 00:00:00', $request->end_date . ' 23:59:59']);
        }

        $orders = $query->orderBy('created_at', 'desc')->paginate(15)->withQueryString();

        // Hitung total tiap status untuk badge counter
        $statusCounts = [
            'all'       => Order::count(),
            'pending'   => Order::where('status', 'pending')->count(),
            'paid'      => Order::where('status', 'paid')->count(),
            'packed'    => Order::where('status', 'packed')->count(),
            'shipped'   => Order::whereIn('status', ['shipped', 'dikirim'])->count(),
            'completed' => Order::whereIn('status', ['completed', 'selesai'])->count(),
            'returned'  => Order::where('status', 'returned')->count(),
            'cancelled' => Order::where('status', 'cancelled')->count(),
        ];

        return view('admin.orders.index', compact('orders', 'statusCounts'));
    }

    // ==========================================
    // MENU 4: KELOLA USER DAN CUSTOMER
    // ==========================================
    public function users(Request $request)
    {
        if (auth()->user()->role !== 'admin') abort(403);

        $query = User::query();

        // Filter Pencarian (case-insensitive untuk PostgreSQL)
        if ($request->filled('search')) {
            $search = mb_strtolower(trim($request->search));
            $query->where(function ($q) use ($search) {
                $q->whereRaw('LOWER(name) LIKE ?', ["%{$search}%"])
                  ->orWhereRaw('LOWER(email) LIKE ?', ["%{$search}%"]);
            });
        }

        // Filter Role
        if ($request->filled('role') && $request->role !== 'all') {
            $query->where('role', $request->role);
        }

        $users = $query->orderBy('created_at', 'desc')->paginate(15)->withQueryString();

        $stats = [
            'total'     => User::count(),
            'admins'    => User::where('role', 'admin')->count(),
            'customers' => User::where('role', 'customer')->count(),
        ];

        return view('admin.users.index', compact('users', 'stats'));
    }

    // Fungsi Hapus User (Khusus Admin)
    public function deleteUser($id)
    {
        if (auth()->user()->role !== 'admin') abort(403);
        
        $user = User::findOrFail($id);
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Anda tidak bisa menghapus akun sendiri.');
        }
        
        $user->delete();
        return back()->with('success', 'Akun pengguna berhasil dihapus.');
    }

    // METHOD BARU: Halaman Laporan dengan Search & Filter
    public function report(Request $request, $type)
    {
        if (auth()->user()->role !== 'admin') abort(403);

        $data = [];
        $title = '';

        // Logic berdasarkan tombol yang diklik
        if ($type == 'revenue' || $type == 'orders') {
            $title = $type == 'revenue' ? 'Laporan Pendapatan (Pesanan Sukses)' : 'Semua Pesanan';
            $query = $type == 'revenue' ? Order::whereIn('status', ['paid', 'packed', 'shipped', 'completed', 'dikirim', 'selesai']) : Order::query();
            
            // Search Bar (grouped inside closure so orWhere never bypasses filters)
            if ($request->filled('search')) {
                $needle = mb_strtolower(trim($request->search));
                $query->where(function ($q) use ($needle) {
                    $q->whereRaw('LOWER(order_number) LIKE ?', ["%{$needle}%"])
                      ->orWhereRaw('LOWER(customer_name) LIKE ?', ["%{$needle}%"]);
                });
            }
            // Filter Tanggal
            if ($request->filled('start_date') && $request->filled('end_date')) {
                $query->whereBetween('created_at', [$request->start_date, $request->end_date . ' 23:59:59']);
            }

            $data = $query->orderBy('created_at', 'desc')->paginate(15)->withQueryString();

        } elseif ($type == 'pending') {
            $title = 'Pesanan Menunggu Pembayaran (Pending)';
            $query = Order::where('status', 'pending');
            if ($request->filled('search')) {
                $needle = mb_strtolower(trim($request->search));
                $query->whereRaw('LOWER(order_number) LIKE ?', ["%{$needle}%"]);
            }
            $data = $query->orderBy('created_at', 'desc')->paginate(15)->withQueryString();

        } elseif ($type == 'customers') {
            $title = 'Daftar Pelanggan Terdaftar';
            $query = User::where('role', 'customer');
            if ($request->filled('search')) {
                $needle = mb_strtolower(trim($request->search));
                $query->where(function ($q) use ($needle) {
                    $q->whereRaw('LOWER(name) LIKE ?', ["%{$needle}%"])
                      ->orWhereRaw('LOWER(email) LIKE ?', ["%{$needle}%"]);
                });
            }
            $data = $query->orderBy('created_at', 'desc')->paginate(15)->withQueryString();

        } elseif ($type == 'products') {
            $title = 'Daftar Produk Terjual';
            // Ambil produk yang pernah terjual
            $query = OrderItem::with('product', 'order')
                ->whereHas('order', function($q) {
                    $q->whereIn('status', ['paid', 'packed', 'shipped', 'completed', 'dikirim', 'selesai']);
                });
            
            if ($request->filled('search')) {
                $query->whereHas('product', function($q) use ($request) {
                    $q->where('name', 'like', '%' . $request->search . '%');
                });
            }
            $data = $query->orderBy('created_at', 'desc')->paginate(15)->withQueryString();
        }

        return view('admin.report', compact('data', 'title', 'type'));
    }

    public function logs(Request $request)
    {
        if (auth()->user()->role !== 'admin') abort(403);

        $query = ActivityLog::with('user');

        if ($request->filled('search')) {
            $needle = mb_strtolower(trim($request->search));
            $query->where(function ($q) use ($needle) {
                $q->whereRaw('LOWER(COALESCE(action, \'\')) LIKE ?', ["%{$needle}%"])
                  ->orWhereRaw('LOWER(COALESCE(description, \'\')) LIKE ?', ["%{$needle}%"])
                  ->orWhereRaw('LOWER(COALESCE(ip_address, \'\')) LIKE ?', ["%{$needle}%"])
                  ->orWhereRaw('LOWER(COALESCE(url, \'\')) LIKE ?', ["%{$needle}%"])
                  ->orWhereHas('user', function ($uq) use ($needle) {
                      $uq->whereRaw('LOWER(name) LIKE ?', ["%{$needle}%"])
                         ->orWhereRaw('LOWER(email) LIKE ?', ["%{$needle}%"]);
                  });
            });
        }

        if ($request->filled('action') && $request->action !== 'all') {
            $query->where('action', $request->action);
        }

        if ($request->filled('date')) {
            $query->whereDate('created_at', $request->date);
        }

        $logs = $query->orderBy('created_at', 'desc')->take(200)->get();
        $actionTypes = ActivityLog::select('action')->distinct()->orderBy('action')->pluck('action');

        return view('admin.logs', compact('logs', 'actionTypes'));
    }

    public function updateStatus(Request $request, $id)
    {
        if (auth()->user()->role !== 'admin') {
            abort(403);
        }

        $request->validate([
            'status'          => 'required|in:pending,paid,packed,shipped,completed,returned,cancelled,dikirim,selesai,retur',
            'tracking_number' => 'nullable|string|max:120',
            'courier_name'    => 'nullable|string|max:80',
        ]);

        $order = Order::with('items')->findOrFail($id);
        $currentEnum = OrderStatus::normalize((string) $order->status);
        $targetEnum = OrderStatus::normalize((string) $request->input('status', $order->status));

        if ($currentEnum->isFinal()) {
            $msg = "Pesanan {$order->order_number} sudah berstatus {$currentEnum->label()} (final) dan tidak dapat diubah lagi.";
            return back()->withErrors(['status' => $msg])->with('error', $msg);
        }

        if ($targetEnum !== $currentEnum && !$currentEnum->canTransitionTo($targetEnum)) {
            $allowedLabels = collect($currentEnum->allowedNextStatuses())
                ->map(fn (OrderStatus $s) => $s->label())
                ->implode(' / ');
            $msg = "Urutan status tidak valid! Pesanan berstatus {$currentEnum->label()} tidak boleh melompat atau mundur ke {$targetEnum->label()}. Tahap yang diizinkan: {$allowedLabels}.";
            return back()->withErrors(['status' => $msg])->with('error', $msg);
        }

        $oldStatus = $currentEnum->value;
        $newStatus = $targetEnum->value;

        $trackingNumber = $request->filled('tracking_number') ? trim($request->tracking_number) : $order->tracking_number;
        $courierName = $request->filled('courier_name') ? trim($request->courier_name) : ($order->courier_name ?: $order->shipping_method);

        $updateData = [
            'status'          => $newStatus,
            'tracking_number' => $trackingNumber,
            'courier_name'    => $courierName,
        ];

        $timestampCol = match ($newStatus) {
            'paid'      => 'paid_at',
            'packed'    => 'packed_at',
            'shipped'   => 'shipped_at',
            'completed' => 'completed_at',
            'cancelled' => 'cancelled_at',
            'returned'  => 'returned_at',
            default     => null,
        };
        if ($timestampCol && !$order->{$timestampCol}) {
            $updateData[$timestampCol] = now();
        }

        DB::transaction(function () use ($order, $updateData, $oldStatus, $newStatus) {
            // Auto-restore stok jika pesanan dibatalkan atau dikembalikan
            if (in_array($newStatus, ['cancelled', 'returned'], true) && !in_array($oldStatus, ['cancelled', 'returned'], true)) {
                OrderService::restoreStock($order);
            }
            $order->update($updateData);
        });

        // Audit Trail Status Log (Aman dari Exception)
        try {
            if (\Schema::hasTable('order_status_logs')) {
                \DB::table('order_status_logs')->insert([
                    'order_id' => $order->id,
                    'from_status' => $oldStatus,
                    'to_status' => $newStatus,
                    'user_id' => auth()->id(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        } catch (\Exception $e) {
            \Log::warning('Status log error: ' . $e->getMessage());
        }

        // Jurnal Akuntansi SIA jika status lunas (Paid)
        try {
            if ($newStatus === 'paid' && $oldStatus !== 'paid' && \Schema::hasTable('journal_entries')) {
                \DB::table('journal_entries')->insert([
                    [
                        'order_id' => $order->id, 
                        'account_name' => 'Kas / Piutang Penjualan', 
                        'debit' => $order->total_amount, 
                        'credit' => 0, 
                        'created_at' => now(), 'updated_at' => now()
                    ],
                    [
                        'order_id' => $order->id, 
                        'account_name' => 'Pendapatan Penjualan Sparepart', 
                        'debit' => 0, 
                        'credit' => $order->total_amount, 
                        'created_at' => now(), 'updated_at' => now()
                    ]
                ]);
            }
        } catch (\Exception $e) {
            \Log::warning('Journal error: ' . $e->getMessage());
        }

        // Activity Log
        try {
            ActivityLog::create([
                'user_id' => auth()->id(),
                'action' => 'ADMIN_UPDATE',
                'description' => 'Admin memperbarui order ' . $order->order_number . ' (Status: ' . strtoupper($newStatus) . ', Resi: ' . ($trackingNumber ?: '-') . ')',
                'ip_address' => request()->ip()
            ]);
        } catch (\Exception $e) {}

        return back()->with('success', 'Status pesanan dan nomor resi berhasil diperbarui!');
    }

    // ==========================================
    // LAPORAN 1: TOTAL PENDAPATAN TOKO LENGKAP
    // ==========================================
    public function revenueReport(Request $request)
    {
        if (auth()->user()->role !== 'admin') abort(403);

        $query = Order::with('items.product')->whereIn('status', ['paid', 'packed', 'shipped', 'completed', 'dikirim', 'selesai']);

        // Search Filter
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function($q) use ($s) {
                $q->where('order_number', 'like', "%{$s}%")
                  ->orWhere('customer_name', 'like', "%{$s}%")
                  ->orWhere('customer_phone', 'like', "%{$s}%")
                  ->orWhere('payment_method', 'like', "%{$s}%");
            });
        }

        // Date Filter Preset & Custom
        $range = $request->get('range', 'all');
        if ($range === 'today') {
            $query->whereDate('created_at', today());
        } elseif ($range === 'week') {
            $query->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()]);
        } elseif ($range === 'month') {
            $query->whereMonth('created_at', now()->month)->whereYear('created_at', now()->year);
        } elseif ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('created_at', [$request->start_date . ' 00:00:00', $request->end_date . ' 23:59:59']);
        }

        $allMatchingOrders = (clone $query)->get();

        // Hitung Total Omzet Kotor, Modal (HPP ~75%), dan Keuntungan Bersih
        $totalGross = $allMatchingOrders->sum('total_amount');
        $totalCost = 0;
        foreach ($allMatchingOrders as $ord) {
            foreach ($ord->items as $it) {
                $itemPrice = $it->price ?: ($it->product->price ?? 0);
                $costPerUnit = round($itemPrice * 0.75); // Standar HPP sparepart 75%
                $totalCost += ($costPerUnit * $it->qty);
            }
        }
        $totalNetProfit = max(0, $totalGross - $totalCost);

        // Pecahan Kategori Pendapatan
        $categoryBreakdown = [];
        foreach ($allMatchingOrders as $ord) {
            foreach ($ord->items as $it) {
                $cat = $it->product->category ?? 'Suku Cadang Umum';
                if (!isset($categoryBreakdown[$cat])) {
                    $categoryBreakdown[$cat] = ['revenue' => 0, 'qty' => 0];
                }
                $categoryBreakdown[$cat]['revenue'] += ($it->price * $it->qty);
                $categoryBreakdown[$cat]['qty'] += $it->qty;
            }
        }

        // Tren Grafik Harian (7 Hari Terakhir)
        $chartDates = [];
        $chartRevenues = [];
        for ($i = 6; $i >= 0; $i--) {
            $d = now()->subDays($i)->format('Y-m-d');
            $dLabel = now()->subDays($i)->format('d M');
            $chartDates[] = $dLabel;
            $dayRev = $allMatchingOrders->filter(function($o) use ($d) {
                return substr($o->created_at, 0, 10) === $d;
            })->sum('total_amount');
            $chartRevenues[] = $dayRev;
        }

        $orders = $query->orderBy('created_at', 'desc')->paginate(15)->withQueryString();

        $periodLabel = match ($range) {
            'today' => 'Hari Ini (' . now()->format('d M Y') . ')',
            'week'  => 'Minggu Ini (' . now()->startOfWeek()->format('d M') . ' – ' . now()->endOfWeek()->format('d M Y') . ')',
            'month' => 'Bulan ' . now()->translatedFormat('F Y'),
            default => ($request->filled('start_date') && $request->filled('end_date'))
                ? date('d M Y', strtotime($request->start_date)) . ' s/d ' . date('d M Y', strtotime($request->end_date))
                : 'Semua Periode',
        };

        return view('admin.reports.revenue', compact(
            'orders', 'allMatchingOrders', 'totalGross', 'totalCost', 'totalNetProfit',
            'categoryBreakdown', 'chartDates', 'chartRevenues', 'range', 'periodLabel'
        ));
    }

    // ==========================================
    // LAPORAN 2: RATA-RATA BELANJA (AOV) & POLA BELANJA
    // ==========================================
    public function aovReport(Request $request)
    {
        if (auth()->user()->role !== 'admin') abort(403);

        $query = Order::with('items')->whereIn('status', ['paid', 'packed', 'shipped', 'completed', 'dikirim', 'selesai']);

        $range = $request->get('range', 'all');
        if ($range === 'today') {
            $query->whereDate('created_at', today());
        } elseif ($range === 'week') {
            $query->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()]);
        } elseif ($range === 'month') {
            $query->whereMonth('created_at', now()->month)->whereYear('created_at', now()->year);
        } elseif ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('created_at', [$request->start_date . ' 00:00:00', $request->end_date . ' 23:59:59']);
        }

        $orders = $query->get();
        $totalOrdersCount = $orders->count();
        $totalRevenue = $orders->sum('total_amount');
        $aov = $totalOrdersCount > 0 ? round($totalRevenue / $totalOrdersCount) : 0;

        // Analisis Pola Belanja: Single-item vs Multi-item
        $singleItemCount = 0;
        $multiItemCount = 0;
        $totalItemsInCarts = 0;

        foreach ($orders as $ord) {
            $itemCount = $ord->items->sum('qty');
            $totalItemsInCarts += $itemCount;
            if ($itemCount <= 1) {
                $singleItemCount++;
            } else {
                $multiItemCount++;
            }
        }

        $avgBasketSize = $totalOrdersCount > 0 ? round($totalItemsInCarts / $totalOrdersCount, 1) : 0;
        $singlePercent = $totalOrdersCount > 0 ? round(($singleItemCount / $totalOrdersCount) * 100, 1) : 0;
        $multiPercent = $totalOrdersCount > 0 ? round(($multiItemCount / $totalOrdersCount) * 100, 1) : 0;

        return view('admin.reports.aov', compact(
            'orders', 'aov', 'totalOrdersCount', 'totalRevenue', 'avgBasketSize',
            'singleItemCount', 'multiItemCount', 'singlePercent', 'multiPercent', 'range'
        ));
    }

    // ==========================================
    // LAPORAN 3: LAPORAN PENJUALAN PER PRODUK (PRODUK TERJUAL)
    // ==========================================
    public function productSalesReport(Request $request)
    {
        if (auth()->user()->role !== 'admin') abort(403);

        $orderQuery = Order::whereIn('status', ['paid', 'packed', 'shipped', 'completed', 'dikirim', 'selesai']);

        $range = $request->get('range', 'all');
        if ($range === 'today') {
            $orderQuery->whereDate('created_at', today());
        } elseif ($range === 'week') {
            $orderQuery->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()]);
        } elseif ($range === 'month') {
            $orderQuery->whereMonth('created_at', now()->month)->whereYear('created_at', now()->year);
        } elseif ($request->filled('start_date') && $request->filled('end_date')) {
            $orderQuery->whereBetween('created_at', [$request->start_date . ' 00:00:00', $request->end_date . ' 23:59:59']);
        }

        $orderIds = $orderQuery->pluck('id');

        $itemsQuery = OrderItem::with('product')
            ->whereIn('order_id', $orderIds);

        if ($request->filled('search')) {
            $s = $request->search;
            $itemsQuery->whereHas('product', function($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('part_number', 'like', "%{$s}%");
            });
        }

        $productStats = $itemsQuery->selectRaw('product_id, SUM(qty) as total_qty, SUM(qty * price) as total_omzet')
            ->groupBy('product_id')
            ->orderByDesc('total_qty')
            ->get();

        $totalUnitsSold = $productStats->sum('total_qty');
        $totalSalesOmzet = $productStats->sum('total_omzet');

        return view('admin.reports.product-sales', compact(
            'productStats', 'totalUnitsSold', 'totalSalesOmzet', 'range'
        ));
    }

    // ==========================================
    // EXPORT LAPORAN KE EXCEL / CSV
    // ==========================================
    public function exportReport(Request $request, $type)
    {
        if (auth()->user()->role !== 'admin') abort(403);

        $filename = "Laporan_{$type}_" . date('Y-m-d') . ".csv";
        $headers = [
            "Content-type" => "text/csv; charset=UTF-8",
            "Content-Disposition" => "attachment; filename={$filename}",
            "Pragma" => "no-cache",
            "Cache-Control" => "must-revalidate, post-check=0, pre-check=0",
            "Expires" => "0"
        ];

        $callback = function() use ($type, $request) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF)); // UTF-8 BOM

            if ($type === 'revenue') {
                fputcsv($file, ['No', 'No Invoice', 'Tanggal & Waktu', 'Pelanggan', 'Metode Pembayaran', 'Total Omzet (Rp)', 'Estimasi Modal (Rp)', 'Untung Bersih (Rp)', 'Status']);
                $orders = Order::whereIn('status', ['paid', 'packed', 'shipped', 'completed', 'dikirim', 'selesai'])->orderBy('created_at', 'desc')->get();
                foreach ($orders as $i => $o) {
                    $modal = round($o->total_amount * 0.75);
                    $profit = max(0, $o->total_amount - $modal);
                    fputcsv($file, [
                        $i + 1, $o->order_number, $o->created_at, $o->customer_name,
                        $o->payment_method, $o->total_amount, $modal, $profit, strtoupper($o->status)
                    ]);
                }
            } elseif ($type === 'product_sales') {
                fputcsv($file, ['No', 'Kode Part / SKU', 'Nama Sparepart', 'Kategori', 'Total Terjual (Unit/Pcs)', 'Total Omzet (Rp)', 'Sisa Stok']);
                $items = OrderItem::with('product')
                    ->whereHas('order', function($q) {
                        $q->whereIn('status', ['paid', 'packed', 'shipped', 'completed', 'dikirim', 'selesai']);
                    })
                    ->selectRaw('product_id, SUM(qty) as total_qty, SUM(qty * price) as total_omzet')
                    ->groupBy('product_id')
                    ->orderByDesc('total_qty')->get();

                foreach ($items as $i => $it) {
                    fputcsv($file, [
                        $i + 1,
                        $it->product->part_number ?? '-',
                        $it->product->name ?? 'Produk',
                        $it->product->category ?? '-',
                        $it->total_qty,
                        $it->total_omzet,
                        $it->product->stock ?? 0
                    ]);
                }
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function showInvoice($id)
    {
        if (auth()->user()->role !== 'admin') abort(403);
        $order = Order::with('items.product')->findOrFail($id);
        return view('order-sukses', compact('order'));
    }
}