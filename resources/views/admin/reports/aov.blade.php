@extends('layouts.admin')

@section('title', 'Analisis Rata-rata Belanja (AOV) & Pola Belanja - PartKu')

@push('styles')
<style>
    .stat-hero { border-radius: 14px; padding: 22px; color: #fff; position: relative; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.06); }
    .hero-aov { background: linear-gradient(135deg, #fd7e14, #d63384); }
    .hero-trans { background: linear-gradient(135deg, #0d6efd, #0043a8); }
    .hero-basket { background: linear-gradient(135deg, #20c997, #138f6a); }
    .hero-title { font-size: 0.8rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.8px; opacity: 0.9; margin-bottom: 6px; }
    .hero-value { font-size: clamp(1.35rem, 2.5vw, 1.85rem); font-weight: 800; margin-bottom: 0; }
    .stat-hero i { position: absolute; right: -8px; bottom: -15px; font-size: 5rem; opacity: 0.15; }
    .report-card { background: #fff; border-radius: 12px; border: 1px solid #e9ecef; box-shadow: 0 1px 4px rgba(0,0,0,0.04); padding: 22px; }
    .insight-card { border-radius: 12px; border-left: 5px solid #cc0000; background: #fff; padding: 18px 20px; box-shadow: 0 1px 4px rgba(0,0,0,0.04); height: 100%; }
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
                <h4 class="fw-bold mb-0">Analisis Rata-Rata Belanja (AOV) &amp; Pola Belanja Konsumen</h4>
            </div>
            <p class="text-muted small mb-0">Evaluasi Average Order Value (AOV), ukuran keranjang, efektivitas promosi bundling, dan perencanaan stok.</p>
        </div>
        <div class="d-flex flex-wrap gap-2 mt-3 mt-md-0 no-print">
            <button onclick="window.print()" class="btn btn-outline-dark btn-sm fw-bold py-2 px-3">
                <i class="bi bi-printer me-1"></i> Cetak Laporan
            </button>
        </div>
    </div>

    {{-- 3 KARTU STATISTIK METRIK AOV --}}
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="stat-hero hero-aov">
                <i class="bi bi-receipt"></i>
                <div class="hero-title">Rata-rata Belanja (AOV)</div>
                <h2 class="hero-value">Rp {{ number_format($aov, 0, ',', '.') }}</h2>
                <div class="small mt-2 opacity-75">Nilai transaksi rata-rata yang dikeluarkan per pelanggan</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-hero hero-trans">
                <i class="bi bi-cart-check"></i>
                <div class="hero-title">Total Transaksi Selesai</div>
                <h2 class="hero-value">{{ number_format($totalOrdersCount, 0, ',', '.') }} Order</h2>
                <div class="small mt-2 opacity-75">Total transaksi berhasil yang dianalisis</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-hero hero-basket">
                <i class="bi bi-bag-check"></i>
                <div class="hero-title">Rata-rata Item Keranjang (Basket Size)</div>
                <h2 class="hero-value">{{ $avgBasketSize }} Pcs / Order</h2>
                <div class="small mt-2 opacity-75">Kuantitas suku cadang per keranjang checkout</div>
            </div>
        </div>
    </div>

    {{-- FILTER RENTANG WAKTU --}}
    <div class="report-card mb-4 no-print">
        <form method="GET" action="{{ route('admin.reports.aov') }}" class="row g-2 align-items-end">
            <div class="col-12 col-lg-5">
                <label class="form-label small fw-bold text-muted mb-1">Preset Rentang Waktu Analisis</label>
                <div class="btn-group btn-group-sm w-100 flex-wrap" role="group">
                    <a href="{{ route('admin.reports.aov', ['range' => 'today']) }}" class="btn {{ request('range') == 'today' ? 'btn-danger' : 'btn-outline-secondary' }}">Hari Ini</a>
                    <a href="{{ route('admin.reports.aov', ['range' => 'week']) }}" class="btn {{ request('range') == 'week' ? 'btn-danger' : 'btn-outline-secondary' }}">Minggu Ini</a>
                    <a href="{{ route('admin.reports.aov', ['range' => 'month']) }}" class="btn {{ request('range') == 'month' ? 'btn-danger' : 'btn-outline-secondary' }}">Bulan Ini</a>
                    <a href="{{ route('admin.reports.aov', ['range' => 'all']) }}" class="btn {{ (!request('range') || request('range') == 'all') ? 'btn-danger' : 'btn-outline-secondary' }}">Semua</a>
                </div>
            </div>
            <div class="col-6 col-md-5 col-lg-2">
                <label class="form-label small fw-bold text-muted mb-1">Dari Tanggal</label>
                <input type="date" name="start_date" class="form-control form-control-sm" value="{{ request('start_date') }}">
            </div>
            <div class="col-6 col-md-5 col-lg-3">
                <label class="form-label small fw-bold text-muted mb-1">Sampai Tanggal</label>
                <input type="date" name="end_date" class="form-control form-control-sm" value="{{ request('end_date') }}">
            </div>
            <div class="col-12 col-md-2 col-lg-2 d-flex gap-2">
                <button type="submit" class="btn btn-danger btn-sm fw-bold w-100">
                    <i class="bi bi-funnel me-1"></i> Filter
                </button>
            </div>
        </form>
    </div>

    {{-- GRAFIK & DISTRIBUSI POLA BELANJA (SINGLE VS MULTI ITEM) --}}
    <div class="row g-4 mb-4">
        <div class="col-lg-5">
            <div class="report-card h-100">
                <h5 class="fw-bold mb-1"><i class="bi bi-pie-chart text-danger me-2"></i>Distribusi Keranjang Belanja</h5>
                <p class="text-muted small mb-3">Persentase keranjang belanja 1 produk tunggal vs banyak produk sekaligus</p>
                <div style="position: relative; height: 230px;">
                    <canvas id="basketChart"></canvas>
                </div>
                <div class="row text-center mt-3 pt-3 border-top">
                    <div class="col-6 border-end">
                        <div class="small text-muted">Beli 1 Produk Saja</div>
                        <h4 class="fw-bold text-dark mb-0">{{ $singlePercent }}%</h4>
                        <div class="text-muted small">({{ $singleItemCount }} Pesanan)</div>
                    </div>
                    <div class="col-6">
                        <div class="small text-muted">Beli Multi-Produk</div>
                        <h4 class="fw-bold text-success mb-0">{{ $multiPercent }}%</h4>
                        <div class="text-muted small">({{ $multiItemCount }} Pesanan)</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="row g-3 h-100">
                {{-- 1. Menganalisis Pola Belanja --}}
                <div class="col-md-6">
                    <div class="insight-card border-primary">
                        <h6 class="fw-bold text-primary mb-2"><i class="bi bi-diagram-3 me-1"></i> 1. Analisis Pola Belanja</h6>
                        <p class="small text-muted mb-0">
                            Mengetahui kecenderungan apakah pelanggan memesan part tunggal saat motor mogok mendadak, atau belanja paket komprehensif (servis rutin). Jika keranjang didominasi 1 item ({{ $singlePercent }}%), terapkan fitur rekomendasi produk komplementer.
                        </p>
                    </div>
                </div>
                {{-- 2. Meningkatkan Pendapatan --}}
                <div class="col-md-6">
                    <div class="insight-card border-success">
                        <h6 class="fw-bold text-success mb-2"><i class="bi bi-cash-stack me-1"></i> 2. Meningkatkan Pendapatan</h6>
                        <p class="small text-muted mb-0">
                            Menaikkan omzet tanpa harus mencari pelanggan baru melalui <em>Up-Selling</em> (misal oli standar ke MPX/SPX sintetis penuh) dan <em>Cross-Selling</em> (menambah busi/filter udara saat checkout oli), memaksimalkan margin nilai setiap pelanggan.
                        </p>
                    </div>
                </div>
                {{-- 3. Evaluasi Strategi Pemasaran --}}
                <div class="col-md-6">
                    <div class="insight-card border-warning">
                        <h6 class="fw-bold text-warning mb-2"><i class="bi bi-tags me-1"></i> 3. Evaluasi Strategi Bundling</h6>
                        <p class="small text-muted mb-0">
                            Menilai efektivitas promo paket bundling (contoh: <strong>Paket Servis CVT</strong> = V-Belt + Roller + Grease). Paket bundling terbukti ampuh mendorong pelanggan berbelanja lebih banyak dalam 1 transaksi.
                        </p>
                    </div>
                </div>
                {{-- 4. Dasar Penentuan Harga & Stok --}}
                <div class="col-md-6">
                    <div class="insight-card border-dark">
                        <h6 class="fw-bold text-dark mb-2"><i class="bi bi-boxes me-1"></i> 4. Penetapan Harga & Stok</h6>
                        <p class="small text-muted mb-0">
                            Membantu bengkel menetapkan ambang batas gratis ongkir (misal order di atas Rp {{ number_format($aov * 1.25, 0, ',', '.') }}) dan memastikan ketersediaan suku cadang fast-moving yang kerap dibeli bersamaan di rak gudang.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('basketChart')?.getContext('2d');
    if (ctx) {
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Beli 1 Part Saja', 'Beli Multi-Part (Bundling/Keranjang Besar)'],
                datasets: [{
                    data: [{{ $singleItemCount ?: 1 }}, {{ $multiItemCount ?: 0 }}],
                    backgroundColor: ['#fd7e14', '#20c997'],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom' }
                },
                cutout: '65%'
            }
        });
    }
});
</script>
@endpush
