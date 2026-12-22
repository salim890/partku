@extends('layouts.admin')

@section('title', 'Dashboard Admin')

@push('styles')
<style>
    body { background-color: #f4f4f4; }
    
    /* 6 Kartu Statistik */
    .stat-card { 
        border-radius: 12px; padding: 20px; color: white; 
        display: block; transition: 0.3s; position: relative; overflow: hidden;
        cursor: pointer; text-decoration: none;
    }
    .stat-card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.15); color: white; }
    .stat-card i { position: absolute; right: -10px; bottom: -20px; font-size: 5.5rem; opacity: 0.15; }
    .stat-title { font-size: 0.82rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.8px; margin-bottom: 5px; opacity: 0.9; }
    .stat-value { font-size: 1.7rem; font-weight: 800; margin-bottom: 0; }
    
    .bg-blue   { background: linear-gradient(135deg, #0d6efd, #0043a8); }
    .bg-green  { background: linear-gradient(135deg, #198754, #0f5132); }
    .bg-orange { background: linear-gradient(135deg, #fd7e14, #d63384); }
    .bg-purple { background: linear-gradient(135deg, #6f42c1, #4b2b8a); }
    .bg-teal   { background: linear-gradient(135deg, #20c997, #138f6a); }
    .bg-dark   { background: linear-gradient(135deg, #343a40, #1a1d20); }
    
    .table th { background: #f8f9fa; font-size: 0.85rem; color: #555; }
    .table td { font-size: 0.9rem; vertical-align: middle; }

    /* Visual Dashboard Chart & Financial Card */
    .chart-card {
        background: #ffffff;
        border-radius: 10px;
        box-shadow: 0 1px 4px rgba(0,0,0,0.06);
        border: 1px solid #e9ecef;
        padding: 20px;
        height: 100%;
        display: flex;
        flex-direction: column;
    }
    .chart-card h4 {
        font-size: 1.2rem;
        font-weight: 700;
        color: #212529;
    }
    .chart-subtitle {
        font-size: 0.78rem;
        color: #888;
        margin-bottom: 12px;
    }
    .fin-table td {
        padding: 7px 4px;
        font-size: 0.86rem;
        border-bottom: 1px solid #f1f3f5;
    }
    .fin-divider td {
        border-top: 2px solid #dee2e6;
    }
    .nav-pills .nav-link {
        color: #666;
        border-radius: 6px;
    }
    .nav-pills .nav-link.active {
        background-color: #cc0000;
        color: white;
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-0">
    
    {{-- Header & Quick Actions --}}
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
        <div>
            <h3 class="fw-bold mb-1">Dashboard Analitik</h3>
            <p class="text-muted mb-0">Ringkasan performa penjualan dan inventaris toko <strong>PartKu</strong></p>
        </div>
        <div class="d-flex flex-wrap gap-2 mt-3 mt-md-0">
            <a href="{{ route('admin.chat.index') }}" class="btn btn-outline-danger fw-bold btn-sm py-2 px-3 position-relative">
                <i class="bi bi-chat-dots-fill me-1"></i> Live Super Chat
                @if(($unreadChats ?? 0) > 0)
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">{{ $unreadChats }}</span>
                @endif
            </a>
            <a href="{{ route('admin.orders.index') }}" class="btn btn-danger fw-bold btn-sm py-2 px-3 shadow-sm">
                <i class="bi bi-receipt me-1"></i> Penjualan / Transaksi
            </a>
            <a href="{{ route('admin.products.index') }}" class="btn btn-dark fw-bold btn-sm py-2 px-3 shadow-sm">
                <i class="bi bi-box-seam me-1"></i> Katalog Produk
            </a>
            <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary fw-bold btn-sm py-2 px-3">
                <i class="bi bi-people me-1"></i> Kelola User
            </a>
        </div>
    </div>

    {{-- BAR RINGKASAN TOTAL PRODUK & PERGERAKAN INVENTORI (BISA DIKLIK) --}}
    @if(isset($inventory))
    <a href="{{ route('admin.products.index', ['analytics' => 1]) }}" class="text-decoration-none d-block mb-4">
        <div class="card border-0 shadow-sm p-3" style="border-radius: 12px; border-left: 5px solid #dc3545 !important; transition: transform .2s;" onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform=''">
            <div class="row g-3 align-items-center">
                <div class="col-md-4">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-3 bg-danger bg-opacity-10 text-danger p-3 d-flex align-items-center justify-content-center">
                            <i class="bi bi-boxes fs-3"></i>
                        </div>
                        <div>
                            <div class="small text-muted fw-semibold text-uppercase">Total Produk Katalog</div>
                            <div class="fs-4 fw-bold text-dark lh-1">{{ $inventory['total_products'] }} Produk</div>
                            <small class="text-danger fw-semibold"><i class="bi bi-cursor-fill me-1"></i>Klik untuk rincian inventori lengkap</small>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-2 text-center border-start-md">
                    <div class="small text-muted">Stok Tersedia</div>
                    <div class="fw-bold fs-5 text-dark">{{ number_format($inventory['total_stock'], 0, ',', '.') }}</div>
                </div>
                <div class="col-6 col-md-2 text-center">
                    <div class="small text-muted">Barang Masuk</div>
                    <div class="fw-bold fs-5 text-primary">{{ number_format($inventory['total_stock_in'], 0, ',', '.') }}</div>
                </div>
                <div class="col-6 col-md-2 text-center">
                    <div class="small text-muted">Barang Laku</div>
                    <div class="fw-bold fs-5 text-success">{{ number_format($inventory['total_sold'], 0, ',', '.') }}</div>
                </div>
                <div class="col-6 col-md-2 text-center">
                    @if($inventory['low_stock_count'] > 0 || $inventory['empty_count'] > 0)
                        <span class="badge bg-danger px-2 py-1 d-inline-block mb-1">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i>{{ $inventory['low_stock_count'] }} Stok Menipis
                        </span>
                        <div class="text-muted" style="font-size: 0.7rem;">{{ $inventory['empty_count'] }} habis &bull; {{ $inventory['fast_count'] }} Fast Moving</div>
                    @else
                        <span class="badge bg-success px-2 py-1 d-inline-block mb-1">Semua Stok Aman</span>
                        <div class="text-muted" style="font-size: 0.7rem;">{{ $inventory['fast_count'] }} Fast &bull; {{ $inventory['medium_count'] }} Med</div>
                    @endif
                </div>
            </div>
        </div>
    </a>
    @endif

    {{-- 6 KARTU STATISTIK UTAMA --}}
    <div class="row g-3 mb-4">
        <div class="col-md-6 col-lg-4">
            <a href="{{ route('admin.reports.revenue') }}" class="stat-card bg-blue" title="Klik untuk melihat Laporan Total Pendapatan Toko Rinci">
                <i class="bi bi-wallet2"></i>
                <div class="stat-title">Total Pendapatan (Omzet)</div>
                <p class="stat-value">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</p>
                <div class="small opacity-75 mt-1"><i class="bi bi-arrow-right-circle me-1"></i>Lihat Laporan Omzet, Modal & Laba</div>
            </a>
        </div>
        <div class="col-md-6 col-lg-4">
            <a href="{{ route('admin.orders.index', ['status' => 'completed']) }}" class="stat-card bg-green">
                <i class="bi bi-cart-check"></i>
                <div class="stat-title">Pesanan Sukses</div>
                <p class="stat-value">{{ $totalOrders }} Transaksi</p>
                <div class="small opacity-75 mt-1"><i class="bi bi-arrow-right-circle me-1"></i>Lihat Pesanan Selesai</div>
            </a>
        </div>
        <div class="col-md-6 col-lg-4">
            <a href="{{ route('admin.reports.aov') }}" class="stat-card bg-orange" title="Klik untuk melihat Analisis Rata-rata Belanja (AOV)">
                <i class="bi bi-receipt"></i>
                <div class="stat-title">Rata-rata Belanja (AOV)</div>
                <p class="stat-value">Rp {{ number_format($aov, 0, ',', '.') }}</p>
                <div class="small opacity-75 mt-1"><i class="bi bi-arrow-right-circle me-1"></i>Analisis Pola Belanja & Bundling</div>
            </a>
        </div>
        
        <div class="col-md-6 col-lg-4">
            <a href="{{ route('admin.orders.index', ['status' => 'pending']) }}" class="stat-card bg-purple">
                <i class="bi bi-hourglass-split"></i>
                <div class="stat-title">Pesanan Menunggu (Pending)</div>
                <p class="stat-value">{{ $pendingOrders }} Pesanan</p>
                <div class="small opacity-75 mt-1"><i class="bi bi-arrow-right-circle me-1"></i>Verifikasi Pembayaran</div>
            </a>
        </div>
        <div class="col-md-6 col-lg-4">
            <a href="{{ route('admin.users.index', ['role' => 'customer']) }}" class="stat-card bg-teal">
                <i class="bi bi-people"></i>
                <div class="stat-title">Pelanggan Terdaftar</div>
                <p class="stat-value">{{ $totalCustomers }} Akun</p>
                <div class="small opacity-75 mt-1"><i class="bi bi-arrow-right-circle me-1"></i>Data Akun Pengguna</div>
            </a>
        </div>
        <div class="col-md-6 col-lg-4">
            <a href="{{ route('admin.reports.product_sales') }}" class="stat-card bg-dark" title="Klik untuk melihat Laporan Penjualan per Produk Terlaris">
                <i class="bi bi-box-seam"></i>
                <div class="stat-title">Total Produk Terjual</div>
                <p class="stat-value">{{ number_format($totalItemsSold, 0, ',', '.') }} pcs</p>
                <div class="small opacity-75 mt-1"><i class="bi bi-arrow-right-circle me-1"></i>Laporan Unit Suku Cadang Laku</div>
            </a>
        </div>
    </div>

    {{-- ============================================================== --}}
    {{-- BARIS 1: JUAL & BELI, KATEGORI SUKU CADANG, PROPORSI KATEGORI --}}
    {{-- ============================================================== --}}
    <div class="row g-4 mb-4">
        {{-- 1. Jual & Pengadaan Stok --}}
        <div class="col-lg-4">
            <div class="chart-card">
                <h4 class="text-center mb-0">Jual & Pengadaan Stok</h4>
                <p class="chart-subtitle text-center">Penjualan vs Estimasi Modal (7 Bulan)</p>
                <div style="position: relative; height: 260px;">
                    <canvas id="jualBeliChart"></canvas>
                </div>
            </div>
        </div>

        {{-- 2. Kategori Suku Cadang --}}
        <div class="col-lg-4">
            <div class="chart-card">
                <h4 class="text-center mb-0">Kategori Suku Cadang</h4>
                <p class="chart-subtitle text-center">Omset (Juta) & Unit Terjual (Pcs)</p>
                <div style="position: relative; height: 260px;">
                    <canvas id="categoryBarChart"></canvas>
                </div>
            </div>
        </div>

        {{-- 3. Proporsi Penjualan Suku Cadang --}}
        <div class="col-lg-4">
            <div class="chart-card">
                <h4 class="text-center mb-0">Proporsi Kategori Suku Cadang</h4>
                <p class="chart-subtitle text-center">Pangsa Pasar Kategori Produk</p>
                <div style="position: relative; height: 260px;">
                    <canvas id="categoryPieChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    {{-- ============================================================== --}}
    {{-- BARIS 2: TREN PENJUALAN, TREN TRANSAKSI, KAS & LABA RUGI --}}
    {{-- ============================================================== --}}
    <div class="row g-4 mb-5">
        {{-- 4. Tren Penjualan --}}
        <div class="col-lg-4">
            <div class="chart-card">
                <h4 class="text-center mb-0">Tren Penjualan</h4>
                <p class="chart-subtitle text-center">Akumulasi Nilai Transaksi Bulanan</p>
                <div style="position: relative; height: 260px;">
                    <canvas id="penjualanLineChart"></canvas>
                </div>
            </div>
        </div>

        {{-- 5. Tren Transaksi --}}
        <div class="col-lg-4">
            <div class="chart-card">
                <h4 class="text-center mb-0">Volume Transaksi</h4>
                <p class="chart-subtitle text-center">Jumlah Pesanan Masuk per Bulan</p>
                <div style="position: relative; height: 260px;">
                    <canvas id="transaksiLineChart"></canvas>
                </div>
            </div>
        </div>

        {{-- 6. Kas Penjualan & Laba Rugi --}}
        <div class="col-lg-4">
            <div class="chart-card">
                <ul class="nav nav-pills nav-fill mb-3" id="finTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active py-1 fw-bold small" id="kas-tab" data-bs-toggle="tab" data-bs-target="#tab-kas" type="button" role="tab">Kas Penjualan</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link py-1 fw-bold small" id="labarugi-tab" data-bs-toggle="tab" data-bs-target="#tab-labarugi" type="button" role="tab">Laba Rugi</button>
                    </li>
                </ul>

                <div class="tab-content" id="finTabsContent">
                    {{-- TAB 1: KAS PENJUALAN --}}
                    <div class="tab-pane fade show active" id="tab-kas" role="tabpanel">
                        <h4 class="text-center mb-2">Kas Penjualan</h4>
                        <div class="d-flex flex-wrap gap-2 justify-content-center mb-3">
                            <input type="date" class="form-control form-control-sm text-center" style="max-width: 135px;" value="{{ date('Y-m-d') }}">
                            <input type="date" class="form-control form-control-sm text-center" style="max-width: 135px;" value="{{ date('Y-m-d') }}">
                        </div>

                        <table class="w-100 fin-table">
                            <tbody>
                                <tr>
                                    <td class="fw-bold">Saldo Awal Kas</td>
                                    <td class="text-end fw-bold">Rp.{{ number_format($kasPenjualan['saldo_awal'], 0, ',', '.') }}</td>
                                </tr>
                                <tr>
                                    <td>Penyesuaian Kas</td>
                                    <td class="text-end">Rp.{{ number_format($kasPenjualan['penyesuaian_kas'], 0, ',', '.') }}</td>
                                </tr>
                                <tr>
                                    <td>Kas Transfer / Bank</td>
                                    <td class="text-end">Rp.{{ number_format($kasPenjualan['kas_transfer'], 0, ',', '.') }}</td>
                                </tr>
                                <tr>
                                    <td>Pengeluaran Stok (HPP)</td>
                                    <td class="text-end text-danger">- Rp.{{ number_format($kasPenjualan['pengeluaran'], 0, ',', '.') }}</td>
                                </tr>
                                <tr>
                                    <td>Pendapatan Penjualan</td>
                                    <td class="text-end text-success">+ Rp.{{ number_format($kasPenjualan['pendapatan'], 0, ',', '.') }}</td>
                                </tr>
                                <tr class="fin-divider bg-light">
                                    <td class="fw-bold text-dark fs-6">Saldo Akhir</td>
                                    <td class="text-end fw-bold text-dark fs-6">Rp.{{ number_format($kasPenjualan['saldo_akhir'], 0, ',', '.') }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    {{-- TAB 2: LABA RUGI --}}
                    <div class="tab-pane fade" id="tab-labarugi" role="tabpanel">
                        <h4 class="text-center mb-2">Laporan Laba Rugi</h4>
                        <div class="d-flex flex-wrap gap-2 justify-content-center mb-3">
                            <input type="date" class="form-control form-control-sm text-center" style="max-width: 135px;" value="{{ date('Y-m-d') }}">
                            <input type="date" class="form-control form-control-sm text-center" style="max-width: 135px;" value="{{ date('Y-m-d') }}">
                        </div>

                        <table class="w-100 fin-table">
                            <tbody>
                                <tr>
                                    <td class="fw-bold">Pendapatan Penjualan</td>
                                    <td class="text-end fw-bold">Rp.{{ number_format($labaRugi['penjualan'], 0, ',', '.') }}</td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Biaya Modal (HPP Suku Cadang)</td>
                                    <td class="text-end text-danger">- Rp.{{ number_format($labaRugi['hpp'], 0, ',', '.') }}</td>
                                </tr>
                                <tr>
                                    <td class="fw-bold text-primary">Laba Kotor</td>
                                    <td class="text-end fw-bold text-primary">Rp.{{ number_format($labaRugi['laba_kotor'], 0, ',', '.') }}</td>
                                </tr>
                                <tr class="fin-divider">
                                    <td class="text-muted small">Biaya Operasional Toko</td>
                                    <td class="text-end small">Rp.0</td>
                                </tr>
                                <tr>
                                    <td class="text-muted small">Biaya Non-Operasional</td>
                                    <td class="text-end small">Rp.0</td>
                                </tr>
                                <tr>
                                    <td class="fw-bold text-primary">Laba Operasi</td>
                                    <td class="text-end fw-bold text-primary">Rp.{{ number_format($labaRugi['laba_operasi'], 0, ',', '.') }}</td>
                                </tr>
                                <tr class="fin-divider bg-light">
                                    <td class="fw-bold fs-6">Laba Bersih</td>
                                    <td class="text-end fw-bold fs-6 text-success">Rp.{{ number_format($labaRugi['laba_bersih'], 0, ',', '.') }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- TABEL PESANAN TERBARU --}}
    <div class="card border-0 shadow-sm p-4 mb-4" style="border-radius: 10px;">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h5 class="fw-bold mb-0"><i class="bi bi-clock-history text-danger me-2"></i> 5 Pesanan Terbaru</h5>
            <a href="{{ route('admin.orders.index') }}" class="btn btn-sm btn-outline-danger fw-bold">
                Lihat Semua Transaksi ({{ $totalOrders }}) <i class="bi bi-arrow-right"></i>
            </a>
        </div>
        <div class="table-responsive">
            <table class="table table-hover border align-middle mb-0">
                <thead>
                    <tr>
                        <th>No. Order</th>
                        <th>Pembeli</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th width="190">Aksi (Ubah Status)</th>
                        <th width="70" class="text-center">Invoice</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($orders as $order)
                    <tr>
                        <td class="fw-bold">{{ $order->order_number }}</td>
                        <td>
                            {{ $order->customer_name }}<br>
                            <small class="text-muted">{{ $order->customer_phone }}</small>
                        </td>
                        <td class="text-danger fw-bold">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</td>
                        <td>
                            @if($order->status == 'pending')
                                <span class="badge bg-warning text-dark">PENDING</span>
                            @elseif($order->status == 'paid')
                                <span class="badge bg-success">PAID</span>
                            @elseif($order->status == 'packed')
                                <span class="badge bg-primary">PACKED</span>
                            @elseif(in_array($order->status, ['shipped', 'dikirim']))
                                <span class="badge bg-info text-dark">SHIPPED</span>
                            @elseif(in_array($order->status, ['completed', 'selesai']))
                                <span class="badge bg-success">COMPLETED</span>
                            @elseif($order->status == 'cancelled')
                                <span class="badge bg-danger">CANCELLED</span>
                            @else
                                <span class="badge bg-secondary">{{ strtoupper($order->status) }}</span>
                            @endif
                        </td>
                        <td>
                            @php
                                $currentEnum = \App\Enums\OrderStatus::normalize((string) $order->status);
                                $isFinal = $currentEnum->isFinal();
                                $allowedNext = array_map(fn($s) => $s->value, $currentEnum->allowedNextStatuses());
                                $allOptions = [
                                    'pending'   => 'Pending',
                                    'paid'      => 'Paid (Lunas)',
                                    'packed'    => 'Packed (Dikemas)',
                                    'shipped'   => 'Shipped (Dikirim)',
                                    'completed' => 'Completed (Selesai)',
                                    'cancelled' => 'Cancelled (Batal)',
                                ];
                            @endphp
                            @if($isFinal)
                                <div class="p-2 rounded-3 bg-light border text-center">
                                    <span class="badge {{ $currentEnum->value === 'completed' ? 'bg-success' : 'bg-danger' }} d-block mb-1">
                                        <i class="bi bi-lock-fill me-1"></i>{{ $currentEnum->label() }}
                                    </span>
                                    <small class="text-muted d-block" style="font-size: 0.72rem;">Status final (terkunci)</small>
                                </div>
                            @else
                                <form action="{{ route('admin.order.status', $order->id) }}" method="POST">
                                    @csrf
                                    @method('PUT')
                                    <div class="d-flex flex-column gap-1">
                                        <select name="status" class="form-select form-select-sm">
                                            @foreach($allOptions as $optVal => $optLabel)
                                                @php
                                                    $isCurrent = ($currentEnum->value === $optVal);
                                                    $isNextAllowed = in_array($optVal, $allowedNext, true);
                                                @endphp
                                                <option value="{{ $optVal }}"
                                                        {{ $isCurrent ? 'selected' : '' }}
                                                        {{ (!$isCurrent && !$isNextAllowed) ? 'disabled' : '' }}>
                                                    {{ $optLabel }}{{ $isNextAllowed ? ' →' : '' }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <button type="submit" class="btn btn-sm btn-danger py-1">Update Status</button>
                                    </div>
                                </form>
                            @endif
                        </td>
                        <td class="text-center">
                            <a href="{{ route('admin.order.invoice', $order->id) }}" class="btn btn-sm btn-outline-dark" target="_blank" title="Lihat Invoice">
                                <i class="bi bi-printer"></i>
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">Belum ada pesanan masuk.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- JURNAL AKUNTANSI (SIA) --}}
    <div class="card border-0 shadow-sm p-4" style="border-radius: 10px;">
        <h5 class="fw-bold mb-3"><i class="bi bi-journal-text text-primary me-2"></i> Jurnal Umum Penjualan (SIA)</h5>
        <div class="table-responsive">
            <table class="table table-sm table-bordered mb-0">
                <thead class="table-light">
                    <tr>
                        <th>No. Order</th>
                        <th>Nama Akun</th>
                        <th class="text-end">Debit (Rp)</th>
                        <th class="text-end">Kredit (Rp)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse(\DB::table('journal_entries')->join('orders', 'orders.id', '=', 'journal_entries.order_id')->orderBy('journal_entries.id', 'desc')->take(6)->get() as $j)
                    <tr>
                        <td>{{ $j->order_number }}</td>
                        <td>{{ $j->account_name }}</td>
                        <td class="text-end">{{ $j->debit > 0 ? number_format($j->debit, 0, ',', '.') : '-' }}</td>
                        <td class="text-end">{{ $j->credit > 0 ? number_format($j->credit, 0, ',', '.') : '-' }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" class="text-center text-muted py-3">Belum ada entri jurnal akuntansi.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>

@push('scripts')
<script>
    document.addEventListener("DOMContentLoaded", function() {
        const monthLabels   = {!! json_encode($monthNames) !!};
        const monthlyJual   = {!! json_encode($monthlyJual) !!};
        const monthlyBeli   = {!! json_encode($monthlyBeli) !!};
        const monthlyTx     = {!! json_encode($monthlyTxCount) !!};

        const categories    = {!! json_encode($categories) !!};
        const catRevenue    = {!! json_encode($categoryRevenue) !!};
        const catQty        = {!! json_encode($categoryQty) !!};

        // 1. Chart: Jual & Pengadaan Stok (HPP)
        new Chart(document.getElementById('jualBeliChart').getContext('2d'), {
            type: 'bar',
            data: {
                labels: monthLabels,
                datasets: [
                    {
                        label: 'Penjualan (Jt)',
                        data: monthlyJual,
                        backgroundColor: '#4c8c4a',
                        borderRadius: 3
                    },
                    {
                        label: 'Pengadaan (Jt)',
                        data: monthlyBeli,
                        backgroundColor: '#a01a68',
                        borderRadius: 3
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        labels: { boxWidth: 14, font: { size: 11 } }
                    }
                },
                scales: {
                    x: {
                        ticks: { font: { size: 11 } },
                        grid: { display: false }
                    },
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(val) { return val + ' jt'; },
                            font: { size: 10 }
                        }
                    }
                }
            }
        });

        // 2. Chart: Kategori Suku Cadang (Omset & Unit)
        new Chart(document.getElementById('categoryBarChart').getContext('2d'), {
            type: 'bar',
            data: {
                labels: categories,
                datasets: [
                    {
                        label: 'Omset (Jt)',
                        data: catRevenue,
                        backgroundColor: '#6b00c7',
                        borderRadius: 3
                    },
                    {
                        label: 'Terjual (Pcs)',
                        data: catQty,
                        backgroundColor: '#00c978',
                        borderRadius: 3
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        labels: { boxWidth: 14, font: { size: 11 } }
                    }
                },
                scales: {
                    x: {
                        ticks: { font: { size: 11, weight: 'bold' } },
                        grid: { display: false }
                    },
                    y: {
                        beginAtZero: true,
                        ticks: {
                            font: { size: 10 }
                        }
                    }
                }
            }
        });

        // 3. Chart: Proporsi Kategori Suku Cadang (Pie Chart)
        new Chart(document.getElementById('categoryPieChart').getContext('2d'), {
            type: 'pie',
            data: {
                labels: categories,
                datasets: [{
                    data: catRevenue.some(v => v > 0) ? catRevenue : catQty,
                    backgroundColor: [
                        '#0d6efd', // Mesin - Biru
                        '#198754', // CVT - Hijau
                        '#dc3545', // Pengereman - Merah
                        '#ffc107'  // Kelistrikan - Kuning
                    ],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        labels: { boxWidth: 12, font: { size: 11 } }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(ctx) {
                                return ' ' + ctx.label + ': ' + ctx.raw + (catRevenue.some(v => v > 0) ? ' Jt' : ' Pcs');
                            }
                        }
                    }
                }
            }
        });

        // 4. Chart: Tren Nilai Penjualan (Line Chart)
        new Chart(document.getElementById('penjualanLineChart').getContext('2d'), {
            type: 'line',
            data: {
                labels: monthLabels,
                datasets: [{
                    label: 'Penjualan (Jt)',
                    data: monthlyJual,
                    borderColor: '#1a73e8',
                    backgroundColor: 'rgba(26, 115, 232, 0.05)',
                    fill: false,
                    borderWidth: 2.5,
                    tension: 0.2,
                    pointBackgroundColor: ['#1a73e8', '#fbbc05', '#795548', '#e91e63', '#00bcd4', '#c2185b', '#1a237e'],
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 2,
                    pointRadius: 5,
                    pointHoverRadius: 7
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        labels: { boxWidth: 14, font: { size: 11 } }
                    }
                },
                scales: {
                    x: {
                        ticks: { font: { size: 11 } },
                        grid: { display: false }
                    },
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(val) { return val + ' jt'; },
                            font: { size: 10 }
                        }
                    }
                }
            }
        });

        // 5. Chart: Volume Transaksi (Line Chart)
        new Chart(document.getElementById('transaksiLineChart').getContext('2d'), {
            type: 'line',
            data: {
                labels: monthLabels,
                datasets: [{
                    label: 'Jumlah Pesanan',
                    data: monthlyTx,
                    borderColor: '#3e2723',
                    backgroundColor: 'rgba(62, 39, 35, 0.05)',
                    fill: false,
                    borderWidth: 2.5,
                    tension: 0.2,
                    pointBackgroundColor: ['#ff9800', '#795548', '#212121', '#4caf50', '#009688', '#37474f', '#cddc39'],
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 2,
                    pointRadius: 5,
                    pointHoverRadius: 7
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        labels: { boxWidth: 14, font: { size: 11 } }
                    }
                },
                scales: {
                    x: {
                        ticks: { font: { size: 11 } },
                        grid: { display: false }
                    },
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1,
                            callback: function(val) { return val + ' trx'; },
                            font: { size: 10 }
                        }
                    }
                }
            }
        });
    });
</script>
@endpush
@endsection
