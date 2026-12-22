<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminProductController;
use App\Http\Controllers\ApiController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\ConsultationController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DiagramController;
use App\Http\Controllers\ForgotPasswordController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

// ==========================================
// RUTE PUBLIK (Bisa diakses tanpa login)
// ==========================================

Route::get('/', [HomeController::class, 'index'])->name('home');

// Katalog & Detail
Route::get('/katalog', [ProductController::class, 'index'])->name('katalog');
Route::get('/produk/{slug}', [ProductController::class, 'show'])->name('produk.detail');

// Keranjang (Bebas diakses)
Route::get('/keranjang', [CartController::class, 'index'])->name('cart.index');
Route::get('/keranjang/ringkasan', [CartController::class, 'summary'])->name('cart.summary');
Route::post('/keranjang/tambah/{id}', [CartController::class, 'add'])->name('cart.add');
Route::put('/keranjang/update/{id}', [CartController::class, 'update'])->name('cart.update');
Route::delete('/keranjang/hapus/{id}', [CartController::class, 'remove'])->name('cart.remove');
Route::delete('/keranjang/kosongkan', [CartController::class, 'clear'])->name('cart.clear');

// CHECKOUT (Bisa Guest / Tanpa Login)
Route::get('/checkout', [OrderController::class, 'index'])->name('checkout');
Route::post('/checkout', [OrderController::class, 'process'])->name('checkout.process');
Route::get('/order-sukses/{id}', [OrderController::class, 'success'])->name('order.success');
Route::post('/order/{id}/upload-bukti', [OrderController::class, 'uploadPaymentProof'])->name('order.upload.proof');
Route::get('/storage/payment_proofs/{filename}', [OrderController::class, 'viewProof'])->name('order.proof.storage');
Route::get('/order/{id}/proof', [OrderController::class, 'showOrderProof'])->name('order.proof.show');
Route::post('/order/{id}/konfirmasi-diterima', [OrderController::class, 'confirmReceived'])->name('order.confirm.received');
Route::post('/order/{id}/pengembalian', [OrderController::class, 'requestReturn'])->name('order.return');
Route::post('/order/{id}/batalkan', [OrderController::class, 'cancelOrder'])->name('order.cancel');

// Lacak Pesanan (Shopee/Tokopedia Style - Tanpa Login maupun Login)
Route::get('/lacak-pesanan', [OrderController::class, 'trackForm'])->name('order.track');
Route::post('/lacak-pesanan', [OrderController::class, 'trackResult'])->name('order.track.result');

// Diagram & Konsultasi
Route::get('/diagram', [DiagramController::class, 'index'])->name('diagram');
Route::get('/diagram/{motor}/{category}', [DiagramController::class, 'show'])->name('diagram.show');
Route::get('/konsultasi', [ConsultationController::class, 'index'])->name('konsultasi');
Route::post('/konsultasi', [ConsultationController::class, 'send'])->name('konsultasi.send');
Route::delete('/konsultasi/hapus', [ConsultationController::class, 'clear'])->name('konsultasi.clear');

// Halaman Statis & Legal (Tentang, Kontak, Kebijakan Privasi, Syarat & Ketentuan, FAQ)
Route::get('/tentang', [PageController::class, 'tentang'])->name('tentang');
Route::get('/kontak', [PageController::class, 'kontak'])->name('kontak');
Route::get('/kebijakan-privasi', [PageController::class, 'kebijakan'])->name('kebijakan');
Route::get('/syarat-ketentuan', [PageController::class, 'syarat'])->name('syarat');
Route::get('/faq', [PageController::class, 'faq'])->name('faq');
Route::get('/whatsapp', [PageController::class, 'whatsapp'])->name('whatsapp');

// Auth (Login & Register)
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:30,1');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
Route::get('/logout', function () {
    return redirect()->route('home');
});
Route::get('/verify-otp', [AuthController::class, 'showVerifyForm'])->name('verify.otp.form');
Route::post('/verify-otp', [AuthController::class, 'verifyOtp'])->name('verify.otp.submit');
Route::post('/resend-otp', [AuthController::class, 'resendOtp'])->middleware('throttle:6,1')->name('verify.otp.resend');

// Health Check (Uptime Monitoring)
Route::get('/health', function () {
    $dbOk = false;
    try {
        \Illuminate\Support\Facades\DB::connection()->getPdo();
        $dbOk = true;
    } catch (\Throwable $e) {
        $dbOk = false;
    }

    return response()->json([
        'status'    => $dbOk ? 'ok' : 'degraded',
        'service'   => 'PartKu E-Commerce',
        'database'  => $dbOk ? 'connected' : 'disconnected',
        'timestamp' => now()->toIso8601String(),
    ], $dbOk ? 200 : 503);
})->name('health');

// Dynamic SEO Sitemap XML
Route::get('/sitemap.xml', function () {
    $urls = collect([
        ['loc' => url('/'), 'priority' => '1.0', 'changefreq' => 'daily'],
        ['loc' => route('katalog'), 'priority' => '0.9', 'changefreq' => 'daily'],
        ['loc' => route('diagram'), 'priority' => '0.8', 'changefreq' => 'weekly'],
        ['loc' => route('konsultasi'), 'priority' => '0.8', 'changefreq' => 'weekly'],
        ['loc' => route('tentang'), 'priority' => '0.6', 'changefreq' => 'monthly'],
        ['loc' => route('kontak'), 'priority' => '0.6', 'changefreq' => 'monthly'],
        ['loc' => route('faq'), 'priority' => '0.6', 'changefreq' => 'monthly'],
    ]);

    try {
        $products = \App\Models\Product::select('slug', 'updated_at')->orderBy('id', 'desc')->get();
        foreach ($products as $product) {
            $urls->push([
                'loc'        => route('produk.detail', $product->slug),
                'lastmod'    => $product->updated_at ? $product->updated_at->toAtomString() : null,
                'priority'   => '0.8',
                'changefreq' => 'weekly',
            ]);
        }
    } catch (\Throwable $e) {}

    $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach ($urls as $u) {
        $xml .= "  <url>\n";
        $xml .= '    <loc>' . htmlspecialchars($u['loc'], ENT_XML1, 'UTF-8') . "</loc>\n";
        if (!empty($u['lastmod'])) {
            $xml .= '    <lastmod>' . $u['lastmod'] . "</lastmod>\n";
        }
        $xml .= '    <changefreq>' . $u['changefreq'] . "</changefreq>\n";
        $xml .= '    <priority>' . $u['priority'] . "</priority>\n";
        $xml .= "  </url>\n";
    }
    $xml .= '</urlset>';

    return response($xml, 200)->header('Content-Type', 'application/xml; charset=UTF-8');
})->name('sitemap');

// Lupa Password
Route::get('/lupa-password', [ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
Route::post('/lupa-password', [ForgotPasswordController::class, 'sendResetLinkEmail'])->name('password.email');
Route::get('/reset-password/{token}', [ForgotPasswordController::class, 'showResetForm'])->name('password.reset');
Route::post('/reset-password', [ForgotPasswordController::class, 'reset'])->name('password.update');

// ==========================================
// RUTE PRIVAT (Wajib Login)
// ==========================================
Route::middleware('auth')->group(function () {

    // Profil & Keamanan Akun (Semua Role: Customer & Admin)
    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [ProfileController::class, 'updateProfile'])->name('profile.update');
    Route::put('/profil/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    // Pembeli
    Route::get('/pesanan-saya', [CustomerController::class, 'orders'])->name('customer.orders');
    Route::get('/pesanan-saya/{id}', [CustomerController::class, 'orderDetail'])->name('customer.order.detail');
    Route::post('/review/{order_id}/{product_id}', [ReviewController::class, 'store'])->name('review.store');

    // Live Support Chat (Customer)
    Route::get('/chat/messages', [ChatController::class, 'getMessages'])->name('chat.messages');
    Route::get('/chat/unread-count', [ChatController::class, 'getCustomerUnreadCount'])->name('chat.unread');
    Route::post('/chat/send', [ChatController::class, 'sendMessage'])->name('chat.send');

    // Admin (Dilindungi middleware admin eksplisit)
    Route::middleware('admin')->group(function () {
        Route::get('/admin', [AdminController::class, 'index'])->name('admin.dashboard');
        Route::get('/admin/orders', [AdminController::class, 'orders'])->name('admin.orders.index');
        Route::get('/admin/users', [AdminController::class, 'users'])->name('admin.users.index');
        Route::get('/admin/chat', [ChatController::class, 'adminIndex'])->name('admin.chat.index');
        Route::get('/admin/chat/unread-count', [ChatController::class, 'getAdminUnreadCount'])->name('admin.chat.unread');
        Route::get('/admin/chat/conversations', [ChatController::class, 'getConversations'])->name('admin.chat.conversations');
        Route::get('/admin/chat/messages/{customerId}', [ChatController::class, 'getAdminMessages'])->name('admin.chat.messages');
        Route::post('/admin/chat/send', [ChatController::class, 'sendAdminMessage'])->name('admin.chat.send');
        Route::get('/admin/logs', [AdminController::class, 'logs'])->name('admin.logs');
        Route::put('/admin/order/{id}/status', [AdminController::class, 'updateStatus'])->name('admin.order.status');
        Route::get('/admin/order/{id}/invoice', [AdminController::class, 'showInvoice'])->name('admin.order.invoice');
        Route::get('/admin/report/{type}', [AdminController::class, 'report'])->name('admin.report');

        // Laporan Khusus Dashboard Analitik
        Route::get('/admin/laporan-pendapatan', [AdminController::class, 'revenueReport'])->name('admin.reports.revenue');
        Route::get('/admin/laporan-aov', [AdminController::class, 'aovReport'])->name('admin.reports.aov');
        Route::get('/admin/laporan-produk-terjual', [AdminController::class, 'productSalesReport'])->name('admin.reports.product_sales');
        Route::get('/admin/laporan/export/{type}', [AdminController::class, 'exportReport'])->name('admin.reports.export');

        Route::delete('/admin/user/{id}', [AdminController::class, 'deleteUser'])->name('admin.user.delete');

        // Admin CRUD Produk
        Route::resource('/admin/products', AdminProductController::class)->names([
            'index'   => 'admin.products.index',
            'create'  => 'admin.products.create',
            'store'   => 'admin.products.store',
            'edit'    => 'admin.products.edit',
            'update'  => 'admin.products.update',
            'destroy' => 'admin.products.destroy',
        ]);
    });
});

// RUTE API PUBLIK (Read-only Katalog Produk JSON untuk Command Palette & Integrasi)
Route::get('/api/v1/products', [ApiController::class, 'products'])->name('api.products');

// WEBHOOK ENDPOINTS (Tanpa CSRF; wajib validasi HMAC-SHA256 via header X-Signature & Idempotency event_id)
Route::post('/api/webhook/payment', [WebhookController::class, 'handlePayment']);
Route::post('/api/webhook/logistics', [WebhookController::class, 'handleLogistics']);
