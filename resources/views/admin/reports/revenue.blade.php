@extends('layouts.admin')

@section('title', 'Laporan Total Pendapatan Toko - PartKu')

@push('styles')
<style>
    .stat-hero {
        border-radius: 14px;
        padding: 22px;
        color: #fff;
        position: relative;
        overflow: hidden;
        box-shadow: 0 4px 15px rgba(0,0,0,0.06);
    }
    .hero-omzet { background: linear-gradient(135deg, #0d6efd, #0b5ed7); }
    .hero-modal { background: linear-gradient(135deg, #6c757d, #495057); }
    .hero-profit { background: linear-gradient(135deg, #198754, #157347); }
    .hero-title { font-size: 0.8rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.8px; opacity: 0.9; margin-bottom: 6px; }
    .hero-value { font-size: clamp(1.35rem, 2.5vw, 1.85rem); font-weight: 800; margin-bottom: 0; }
    .stat-hero i { position: absolute; right: -8px; bottom: -15px; font-size: 5rem; opacity: 0.15; }
    .report-card { background: #fff; border-radius: 12px; border: 1px solid #e9ecef; box-shadow: 0 1px 4px rgba(0,0,0,0.04); padding: 20px; }
    .table th { background: #f8f9fa; font-size: 0.8rem; color: #555; text-transform: uppercase; letter-spacing: 0.4px; }
    .table td { font-size: 0.86rem; vertical-align: middle; }

    /* Print-Only Official Accounting Report */
    .print-only-report {
        display: none;
    }

    @media print {
        @page {
            size: A4 landscape;
            margin: 10mm;
        }

        * {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
            color-adjust: exact !important;
        }

        html, body {
            background: #ffffff !important;
            margin: 0 !important;
            padding: 0 !important;
            width: 100% !important;
            max-width: 100% !important;
            font-size: 10px !important;
            color: #111827 !important;
        }

        .sidebar,
        #adminSidebar,
        #adminSidebarBackdrop,
        .topbar,
        .no-print,
        .screen-only-report,
        .alert {
            display: none !important;
        }

        .main-content,
        .main-content.expanded {
            margin-left: 0 !important;
            padding: 0 !important;
            width: 100% !important;
            min-height: auto !important;
        }

        .print-only-report {
            display: block !important;
            width: 100% !important;
        }

        .print-corp-kop {
            border-bottom: 3px solid #b91c1c;
            padding-bottom: 10px;
            margin-bottom: 14px;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
        }

        .print-exec-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
            margin-bottom: 14px;
        }

        .print-exec-box {
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 8px 10px;
            background: #f8fafc !important;
        }

        .print-acc-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 9.5px;
        }

        .print-acc-table th {
            background: #141720 !important;
            color: #ffffff !important;
            padding: 7px 6px;
            border: 1px solid #1e293b;
            text-transform: uppercase;
            font-size: 8.5px;
        }

        .print-acc-table td {
            padding: 6px;
            border: 1px solid #cbd5e1;
            vertical-align: top;
        }

        .print-acc-table tbody tr:nth-child(even) {
            background: #f8fafc !important;
        }

        .print-acc-table tfoot td {
            background: #fee2e2 !important;
            color: #7f1d1d !important;
            font-weight: 800;
            border: 1px solid #fca5a5;
            padding: 8px 6px;
        }

        .print-sign-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            margin-top: 24px;
            page-break-inside: avoid;
        }
    }
</style>
@endpush

@section('content')
@php
    $allOrdersList = $allMatchingOrders ?? $orders;
    $sumOmzet = 0;
    $sumModal = 0;
    $sumProfit = 0;
@endphp

{{-- =================================================================
     SCREEN-ONLY INTERACTIVE REPORT
     ================================================================= --}}
<div class="container-fluid px-0 screen-only-report">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                <a href="{{ route('admin.dashboard') }}" class="btn btn-sm btn-outline-secondary py-1 px-2"><i class="bi bi-arrow-left"></i> Kembali</a>
                <h4 class="fw-bold mb-0">Laporan Total Pendapatan Toko</h4>
            </div>
            <p class="text-muted small mb-0">Analisis keuangan komprehensif: Omzet kotor, modal pengadaan HPP, untung bersih, dan rincian transaksi sukses.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.reports.export', ['type' => 'revenue']) }}" class="btn btn-success btn-sm fw-bold py-2 px-3 shadow-sm">
                <i class="bi bi-file-earmark-spreadsheet me-1"></i> Ekspor Excel / CSV
            </a>
            <button type="button" onclick="window.print()" class="btn btn-dark btn-sm fw-bold py-2 px-3">
                <i class="bi bi-printer me-1"></i> Cetak Dokumen
            </button>
        </div>
    </div>

    {{-- 3 KARTU HERO UTAMA --}}
    <div class="row g-3 mb-4">
        <div class="col-12 col-md-4">
            <div class="stat-hero hero-omzet">
                <i class="bi bi-wallet2"></i>
                <div class="hero-title">Total Omzet (Kotor)</div>
                <h2 class="hero-value">Rp {{ number_format($totalGross, 0, ',', '.') }}</h2>
                <div class="small mt-2 opacity-75">Dari seluruh transaksi berstatus Lunas / Selesai</div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="stat-hero hero-modal">
                <i class="bi bi-box-seam"></i>
                <div class="hero-title">Total Modal (HPP Part)</div>
                <h2 class="hero-value">Rp {{ number_format($totalCost, 0, ',', '.') }}</h2>
                <div class="small mt-2 opacity-75">Estimasi beban pengadaan stok suku cadang</div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="stat-hero hero-profit">
                <i class="bi bi-graph-up-arrow"></i>
                <div class="hero-title">Total Keuntungan Bersih</div>
                <h2 class="hero-value">Rp {{ number_format($totalNetProfit, 0, ',', '.') }}</h2>
                <div class="small mt-2 opacity-75">Margin keuntungan bersih operasional bengkel</div>
            </div>
        </div>
    </div>

    {{-- FILTER FORM --}}
    <div class="report-card mb-4">
        <form method="GET" action="{{ route('admin.reports.revenue') }}" class="row g-2 align-items-end">
            <div class="col-12 col-md-6 col-lg-3">
                <label class="form-label small fw-bold text-muted mb-1">Cari Laporan / Transaksi</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="No Invoice / Pelanggan / HP..." value="{{ request('search') }}">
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
                <label class="form-label small fw-bold text-muted mb-1">Preset Rentang Waktu</label>
                <div class="btn-group btn-group-sm w-100 flex-wrap" role="group">
                    <a href="{{ route('admin.reports.revenue', ['range' => 'today']) }}" class="btn {{ request('range') == 'today' ? 'btn-danger' : 'btn-outline-secondary' }}">Hari Ini</a>
                    <a href="{{ route('admin.reports.revenue', ['range' => 'week']) }}" class="btn {{ request('range') == 'week' ? 'btn-danger' : 'btn-outline-secondary' }}">Minggu Ini</a>
                    <a href="{{ route('admin.reports.revenue', ['range' => 'month']) }}" class="btn {{ request('range') == 'month' ? 'btn-danger' : 'btn-outline-secondary' }}">Bulan Ini</a>
                    <a href="{{ route('admin.reports.revenue', ['range' => 'all']) }}" class="btn {{ (!request('range') || request('range') == 'all') ? 'btn-danger' : 'btn-outline-secondary' }}">Semua</a>
                </div>
            </div>
            <div class="col-12 col-md-4 col-lg-2 d-flex gap-2">
                <button type="submit" class="btn btn-danger btn-sm fw-bold w-100">
                    <i class="bi bi-funnel me-1"></i> Terapkan
                </button>
                <a href="{{ route('admin.reports.revenue') }}" class="btn btn-outline-secondary btn-sm" title="Reset Filter"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </form>
    </div>

    {{-- GRAFIK & KATEGORI --}}
    <div class="row g-4 mb-4">
        <div class="col-12 col-lg-8">
            <div class="report-card h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0"><i class="bi bi-graph-up text-danger me-2"></i>Tren Pendapatan Harian</h5>
                    <span class="badge bg-light text-dark border">7 Hari Terakhir</span>
                </div>
                <div style="position: relative; height: 260px;">
                    <canvas id="revenueTrendChart"></canvas>
                </div>
            </div>
        </div>
        <div class="col-12 col-lg-4">
            <div class="report-card h-100">
                <h5 class="fw-bold mb-3"><i class="bi bi-pie-chart text-primary me-2"></i>Pecahan Kategori Produk</h5>
                @if(count($categoryBreakdown))
                    <div class="table-responsive">
                        <table class="table table-sm table-borderless fin-table mb-0">
                            <tbody>
                                @foreach($categoryBreakdown as $catName => $stat)
                                    <tr>
                                        <td>
                                            <span class="fw-semibold">{{ $catName }}</span>
                                            <div class="small text-muted">{{ $stat['qty'] }} unit terjual</div>
                                        </td>
                                        <td class="text-end fw-bold text-dark">
                                            Rp {{ number_format($stat['revenue'], 0, ',', '.') }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="text-muted small text-center my-4">Belum ada data pecahan kategori pada periode ini.</p>
                @endif
            </div>
        </div>
    </div>

    {{-- TABEL RINCIAN TRANSAKSI SUKSES (PAGINATED ON SCREEN) --}}
    <div class="report-card">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h5 class="fw-bold mb-0"><i class="bi bi-receipt-cutoff text-success me-2"></i>Tabel Rincian Transaksi Sukses</h5>
                <p class="text-muted small mb-0">Menampilkan pesanan berstatus Lunas / Dikemas / Dikirim / Selesai</p>
            </div>
            <span class="badge bg-success bg-opacity-10 text-success border border-success-subtle px-2 py-1">
                Total: {{ $orders->total() }} Transaksi
            </span>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>ID Transaksi / Invoice</th>
                        <th>Tanggal &amp; Waktu</th>
                        <th>Nama Pelanggan</th>
                        <th>Metode Pembayaran</th>
                        <th class="text-end">Nominal (Omzet)</th>
                        <th class="text-end">Estimasi Modal</th>
                        <th class="text-end">Untung Bersih</th>
                        <th class="text-center">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($orders as $index => $order)
                        @php
                            $estModal = round($order->total_amount * 0.75);
                            $estProfit = max(0, $order->total_amount - $estModal);
                        @endphp
                        <tr>
                            <td class="text-muted small">{{ $orders->firstItem() + $index }}</td>
                            <td>
                                <a href="{{ route('admin.order.invoice', $order->id) }}" target="_blank" class="fw-bold text-danger text-decoration-none font-monospace">
                                    {{ $order->order_number }}
                                </a>
                            </td>
                            <td class="small text-muted text-nowrap">{{ $order->created_at->format('d/m/Y H:i') }} WIB</td>
                            <td>
                                <div class="fw-bold">{{ $order->customer_name }}</div>
                                <div class="small text-muted">{{ $order->customer_phone ?? '-' }}</div>
                            </td>
                            <td><span class="badge bg-light text-dark border">{{ $order->payment_method }}</span></td>
                            <td class="text-end fw-bold text-dark text-nowrap">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</td>
                            <td class="text-end text-muted small text-nowrap">Rp {{ number_format($estModal, 0, ',', '.') }}</td>
                            <td class="text-end fw-bold text-success text-nowrap">+Rp {{ number_format($estProfit, 0, ',', '.') }}</td>
                            <td class="text-center">
                                <span class="badge bg-success text-white">{{ strtoupper($order->status) }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">
                                <i class="bi bi-wallet-x fs-1 d-block mb-2 text-secondary"></i>
                                Tidak ada transaksi sukses yang ditemukan pada filter ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($orders->hasPages())
            <div class="mt-4 d-flex justify-content-end">
                {{ $orders->links() }}
            </div>
        @endif
    </div>
</div>

{{-- =================================================================
     PRINT-ONLY OFFICIAL CORPORATE ACCOUNTING DOCUMENT
     ================================================================= --}}
<div class="print-only-report">
    {{-- Kop Laporan Resmi --}}
    <div class="print-corp-kop">
        <div class="d-flex align-items-center gap-3">
            <img src="{{ asset('images/honda-logo.png') }}" alt="PartKu" style="height: 44px; object-fit: contain;">
            <div>
                <div class="fw-bold" style="font-size: 16px; color: #b91c1c;">PT PARTKU INDONESIA</div>
                <div class="fw-bold" style="font-size: 13px; letter-spacing: 0.4px;">LAPORAN REKAPITULASI PENDAPATAN &amp; PENJUALAN</div>
                <div style="font-size: 9px; color: #475569;">Jl. Raya Gamer, Kec. Pekalongan Timur, Kota Pekalongan • Telp: 0821-2962-6596 • halo@partku.id</div>
            </div>
        </div>
        <div class="text-end" style="font-size: 9.5px; line-height: 1.5;">
            <div><strong>Periode Laporan:</strong> {{ $periodLabel ?? 'Semua Periode' }}</div>
            <div><strong>Tanggal Cetak:</strong> {{ now()->format('d F Y, H:i') }} WIB</div>
            <div><strong>Dicetak Oleh:</strong> {{ auth()->user()->name ?? 'Administrator' }}</div>
        </div>
    </div>

    {{-- Ringkasan Eksekutif --}}
    <div class="print-exec-grid">
        <div class="print-exec-box">
            <div style="font-size: 8px; text-transform: uppercase; color: #475569; font-weight: 700;">Total Omzet Kotor</div>
            <div style="font-size: 13px; font-weight: 800; color: #1d4ed8;">Rp {{ number_format($totalGross, 0, ',', '.') }}</div>
        </div>
        <div class="print-exec-box">
            <div style="font-size: 8px; text-transform: uppercase; color: #475569; font-weight: 700;">Total Modal (HPP)</div>
            <div style="font-size: 13px; font-weight: 800; color: #334155;">Rp {{ number_format($totalCost, 0, ',', '.') }}</div>
        </div>
        <div class="print-exec-box">
            <div style="font-size: 8px; text-transform: uppercase; color: #475569; font-weight: 700;">Total Keuntungan Bersih</div>
            <div style="font-size: 13px; font-weight: 800; color: #15803d;">Rp {{ number_format($totalNetProfit, 0, ',', '.') }}</div>
        </div>
        <div class="print-exec-box">
            <div style="font-size: 8px; text-transform: uppercase; color: #475569; font-weight: 700;">Total Transaksi Valid</div>
            <div style="font-size: 13px; font-weight: 800; color: #b91c1c;">{{ $allOrdersList->count() }} Transaksi</div>
        </div>
    </div>

    {{-- Tabel Rincian Transaksi Penuh (10 Kolom) --}}
    <table class="print-acc-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 28px;">No</th>
                <th style="width: 110px;">No. Invoice</th>
                <th style="width: 85px;">Tanggal &amp; Waktu</th>
                <th style="width: 115px;">Nama Pelanggan</th>
                <th>Rincian Item Terjual</th>
                <th style="width: 90px;">Metode Bayar</th>
                <th class="text-center" style="width: 65px;">Status</th>
                <th class="text-end" style="width: 85px;">Omzet Kotor</th>
                <th class="text-end" style="width: 80px;">Modal HPP</th>
                <th class="text-end" style="width: 85px;">Untung Bersih</th>
            </tr>
        </thead>
        <tbody>
            @forelse($allOrdersList as $idx => $ord)
                @php
                    $rowOmzet = (int) $ord->total_amount;
                    $rowModal = 0;
                    foreach ($ord->items as $it) {
                        $unitP = $it->price ?: ($it->product->price ?? 0);
                        $rowModal += round($unitP * 0.75) * $it->qty;
                    }
                    if ($rowModal === 0 && $rowOmzet > 0) {
                        $rowModal = round($rowOmzet * 0.75);
                    }
                    $rowProfit = max(0, $rowOmzet - $rowModal);
                    $sumOmzet += $rowOmzet;
                    $sumModal += $rowModal;
                    $sumProfit += $rowProfit;
                @endphp
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td class="font-monospace fw-bold">{{ $ord->order_number }}</td>
                    <td>{{ $ord->created_at->format('d/m/Y H:i') }}</td>
                    <td>
                        <strong>{{ $ord->customer_name }}</strong><br>
                        <span style="color: #64748b;">{{ $ord->customer_phone ?? '-' }}</span>
                    </td>
                    <td>
                        @foreach($ord->items as $it)
                            <div>• {{ $it->product_name_snapshot ?? ($it->product->name ?? 'Produk') }} ({{ $it->qty }}x)</div>
                        @endforeach
                    </td>
                    <td>{{ $ord->payment_method }}</td>
                    <td class="text-center fw-bold">{{ strtoupper($ord->status) }}</td>
                    <td class="text-end fw-bold">Rp {{ number_format($rowOmzet, 0, ',', '.') }}</td>
                    <td class="text-end">Rp {{ number_format($rowModal, 0, ',', '.') }}</td>
                    <td class="text-end fw-bold" style="color: #15803d;">Rp {{ number_format($rowProfit, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" class="text-center py-3">Tidak ada transaksi pada periode laporan ini.</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <td colspan="7" class="text-end text-uppercase">TOTAL AKHIR PERIODE ({{ $allOrdersList->count() }} TRANSAKSI)</td>
                <td class="text-end">Rp {{ number_format($sumOmzet, 0, ',', '.') }}</td>
                <td class="text-end">Rp {{ number_format($sumModal, 0, ',', '.') }}</td>
                <td class="text-end">Rp {{ number_format($sumProfit, 0, ',', '.') }}</td>
            </tr>
        </tfoot>
    </table>

    {{-- Area Pengesahan / Tanda Tangan --}}
    <div class="print-sign-grid">
        <div class="text-center" style="font-size: 9.5px;">
            <div>Mengetahui,</div>
            <div class="fw-bold">Pimpinan / Owner PartKu</div>
            <div style="height: 55px;"></div>
            <div class="fw-bold text-decoration-underline">( ___________________________ )</div>
        </div>
        <div class="text-center" style="font-size: 9.5px;">
            <div>Pekalongan, {{ now()->format('d F Y') }}</div>
            <div class="fw-bold">Dibuat Oleh, Admin Keuangan</div>
            <div style="height: 55px;"></div>
            <div class="fw-bold text-decoration-underline">( {{ auth()->user()->name ?? 'Administrator' }} )</div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('revenueTrendChart')?.getContext('2d');
    if (ctx) {
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: {!! json_encode($chartDates) !!},
                datasets: [{
                    label: 'Pendapatan (Rp)',
                    data: {!! json_encode($chartRevenues) !!},
                    borderColor: '#cc0000',
                    backgroundColor: 'rgba(204, 0, 0, 0.08)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.35,
                    pointBackgroundColor: '#cc0000',
                    pointRadius: 4,
                    pointHoverRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return 'Omzet: Rp ' + context.parsed.y.toLocaleString('id-ID');
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return 'Rp ' + (value / 1000).toLocaleString('id-ID') + 'k';
                            }
                        }
                    }
                }
            }
        });
    }
});
</script>
@endpush
