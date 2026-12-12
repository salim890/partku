@extends('layouts.admin')

@section('title', 'Laporan Penjualan per Produk Terjual - PartKu')

@push('styles')
<style>
    .stat-hero { border-radius: 14px; padding: 22px; color: #fff; position: relative; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.06); }
    .hero-qty { background: linear-gradient(135deg, #1a1d20, #343a40); }
    .hero-omzet { background: linear-gradient(135deg, #0d6efd, #0043a8); }
    .hero-title { font-size: 0.8rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.8px; opacity: 0.9; margin-bottom: 6px; }
    .hero-value { font-size: clamp(1.35rem, 2.5vw, 1.85rem); font-weight: 800; margin-bottom: 0; }
    .stat-hero i { position: absolute; right: -8px; bottom: -15px; font-size: 5rem; opacity: 0.15; }
    .report-card { background: #fff; border-radius: 12px; border: 1px solid #e9ecef; box-shadow: 0 1px 4px rgba(0,0,0,0.04); padding: 22px; }
    .table th { background: #f8f9fa; font-size: 0.82rem; color: #555; text-transform: uppercase; letter-spacing: 0.5px; }
    .table td { font-size: 0.88rem; vertical-align: middle; }
    @media print {
        * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
        .sidebar, #adminSidebar, #adminSidebarBackdrop, .topbar, .no-print, .alert { display: none !important; }
        .main-content, .main-content.expanded { margin-left: 0 !important; padding: 0 !important; width: 100% !important; }
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-0">
    
    {{-- Header & Toolbar --}}
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
        <div>
            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                <a href="{{ route('admin.dashboard') }}" class="btn btn-sm btn-outline-secondary py-1 px-2 no-print"><i class="bi bi-arrow-left"></i> Kembali</a>
                <h4 class="fw-bold mb-0">Laporan Penjualan per Produk (Suku Cadang Terjual)</h4>
            </div>
            <p class="text-muted small mb-0">Pantau performa unit terjual per item suku cadang Honda, omzet per produk, dan sisa stok fisik gudang.</p>
        </div>
        <div class="d-flex flex-wrap gap-2 mt-3 mt-md-0 no-print">
            <a href="{{ route('admin.reports.export', ['type' => 'product_sales']) }}" class="btn btn-success btn-sm fw-bold py-2 px-3 shadow-sm">
                <i class="bi bi-file-earmark-spreadsheet me-1"></i> Ekspor Excel / CSV
            </a>
            <button onclick="window.print()" class="btn btn-outline-dark btn-sm fw-bold py-2 px-3">
                <i class="bi bi-printer me-1"></i> Cetak Dokumen
            </button>
        </div>
    </div>

    {{-- KARTU HERO METRIK UTAMA --}}
    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="stat-hero hero-qty">
                <i class="bi bi-box-seam"></i>
                <div class="hero-title">Total Kuantitas Produk Terjual</div>
                <h2 class="hero-value">{{ number_format($totalUnitsSold, 0, ',', '.') }} <span class="fs-4 fw-normal">Unit / Pcs</span></h2>
                <div class="small mt-2 opacity-75">Dihitung berdasarkan jumlah fisik barang (qty) dari pesanan Sukses (Paid / Completed)</div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="stat-hero hero-omzet">
                <i class="bi bi-cash-coin"></i>
                <div class="hero-title">Total Omzet Penjualan Produk</div>
                <h2 class="hero-value">Rp {{ number_format($totalSalesOmzet, 0, ',', '.') }}</h2>
                <div class="small mt-2 opacity-75">Akumulasi pendapatan kotor dari suku cadang yang laku terjual</div>
            </div>
        </div>
    </div>

    {{-- FILTER FORM --}}
    <div class="report-card mb-4 no-print">
        <form method="GET" action="{{ route('admin.reports.product_sales') }}" class="row g-2 align-items-end">
            <div class="col-12 col-md-6 col-lg-4">
                <label class="form-label small fw-bold text-muted mb-1">Cari Nama Part / Nomor Suku Cadang</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Contoh: MPX, V-Belt, Busi, 08232..." value="{{ request('search') }}">
                </div>
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <label class="form-label small fw-bold text-muted mb-1">Dari Tanggal</label>
                <input type="date" name="start_date" class="form-control form-control-sm" value="{{ request('start_date') }}">
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <label class="form-label small fw-bold text-muted mb-1">Sampai Tanggal</label>
                <input type="date" name="end_date" class="form-control form-control-sm" value="{{ request('end_date') }}">
            </div>
            <div class="col-12 col-md-8 col-lg-3">
                <label class="form-label small fw-bold text-muted mb-1">Rentang Waktu</label>
                <div class="btn-group btn-group-sm w-100 flex-wrap" role="group">
                    <a href="{{ route('admin.reports.product_sales', ['range' => 'today']) }}" class="btn {{ request('range') == 'today' ? 'btn-danger' : 'btn-outline-secondary' }}">Hari Ini</a>
                    <a href="{{ route('admin.reports.product_sales', ['range' => 'week']) }}" class="btn {{ request('range') == 'week' ? 'btn-danger' : 'btn-outline-secondary' }}">Minggu Ini</a>
                    <a href="{{ route('admin.reports.product_sales', ['range' => 'month']) }}" class="btn {{ request('range') == 'month' ? 'btn-danger' : 'btn-outline-secondary' }}">Bulan Ini</a>
                    <a href="{{ route('admin.reports.product_sales', ['range' => 'all']) }}" class="btn {{ (!request('range') || request('range') == 'all') ? 'btn-danger' : 'btn-outline-secondary' }}">Semua</a>
                </div>
            </div>
            <div class="col-12 col-md-4 col-lg-1">
                <button type="submit" class="btn btn-danger btn-sm fw-bold w-100">
                    <i class="bi bi-funnel"></i>
                </button>
            </div>
        </form>
    </div>

    {{-- TABEL RINCIAN PRODUK TERLARIS & SISA STOK --}}
    <div class="report-card">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h5 class="fw-bold mb-0"><i class="bi bi-award text-warning me-2"></i>Daftar Suku Cadang Terlaris (Ranking Penjualan)</h5>
                <p class="text-muted small mb-0">Disortir berdasarkan kuantitas unit terbanyak yang terjual</p>
            </div>
            <span class="badge bg-dark px-2 py-1">{{ $productStats->count() }} Produk Laku</span>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th class="text-center" style="width: 50px;">Rank</th>
                        <th>Foto & Nama Produk</th>
                        <th>SKU / Nomor Part</th>
                        <th>Kategori</th>
                        <th class="text-center">Jumlah Terjual (Qty)</th>
                        <th class="text-end">Total Omzet Produk</th>
                        <th class="text-center">Sisa Stok Fisik</th>
                        <th class="text-center">Status Restock</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($productStats as $index => $stat)
                        @php
                            $prod = $stat->product;
                            $stock = $prod->stock ?? 0;
                            $stockStatus = 'Aman';
                            $badgeClass = 'bg-success';
                            if ($stock <= 0) {
                                $stockStatus = 'Habis';
                                $badgeClass = 'bg-danger';
                            } elseif ($stock <= 5) {
                                $stockStatus = 'Perlu Restock Segera';
                                $badgeClass = 'bg-warning text-dark';
                            }
                        @endphp
                        <tr>
                            <td class="text-center fw-bold">
                                @if($index == 0)
                                    <span class="badge bg-warning text-dark px-2 py-1"><i class="bi bi-trophy-fill"></i> #1</span>
                                @elseif($index == 1)
                                    <span class="badge bg-secondary text-white px-2 py-1">#2</span>
                                @elseif($index == 2)
                                    <span class="badge bg-danger text-white px-2 py-1">#3</span>
                                @else
                                    <span class="text-muted">{{ $index + 1 }}</span>
                                @endif
                            </td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <img src="{{ $prod->image_url ?? asset('images/default-part.png') }}" alt="{{ $prod->name ?? 'Part' }}" style="width: 48px; height: 48px; object-fit: contain;" class="rounded border p-1 me-2 bg-white">
                                    <div>
                                        <div class="fw-bold text-dark">{{ $prod->name ?? 'Nama Suku Cadang' }}</div>
                                        <div class="small text-muted">{{ $prod->motor_models ?? 'Universal Honda' }}</div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="font-monospace fw-semibold text-secondary">{{ $prod->part_number ?? '-' }}</span>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border">{{ $prod->category ?? 'Sparepart' }}</span>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-primary fs-6 px-3 py-1 font-monospace">
                                    {{ number_format($stat->total_qty, 0, ',', '.') }} pcs
                                </span>
                            </td>
                            <td class="text-end fw-bold text-dark">
                                Rp {{ number_format($stat->total_omzet, 0, ',', '.') }}
                            </td>
                            <td class="text-center font-monospace fw-bold {{ $stock <= 5 ? 'text-danger' : 'text-dark' }}">
                                {{ $stock }} unit
                            </td>
                            <td class="text-center">
                                <span class="badge {{ $badgeClass }} px-2 py-1">
                                    {{ $stockStatus }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="bi bi-box-seam fs-1 d-block mb-2 text-secondary"></i>
                                Belum ada riwayat produk terjual pada filter rentang waktu ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
