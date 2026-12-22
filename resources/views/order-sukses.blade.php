@extends('layouts.app')

@section('title', 'Invoice ' . $order->order_number)

@push('styles')
<style>
    .invoice-shell {
        max-width: 860px;
        margin: 0 auto;
    }

    .invoice-doc {
        background: #ffffff;
        border-radius: 24px;
        border: 1px solid rgba(20, 20, 24, 0.1);
        box-shadow: 0 20px 45px -15px rgba(15, 17, 25, 0.12);
        overflow: hidden;
    }

    .invoice-corp-header {
        background: linear-gradient(135deg, #141720 0%, #2b0a12 55%, #b91c1c 100%);
        color: #ffffff;
        padding: 28px 32px;
        position: relative;
    }

    .invoice-corp-accent {
        height: 5px;
        background: linear-gradient(90deg, #ff2e00 0%, #f59e0b 50%, #e11d48 100%);
    }

    .invoice-meta-box {
        background: #f8f7f6;
        border: 1px solid #ece8e6;
        border-radius: 14px;
        padding: 16px 18px;
        height: 100%;
    }

    .invoice-items-table th {
        background: #141720 !important;
        color: #ffffff !important;
        font-size: 0.78rem;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        padding: 11px 12px;
        border: none;
    }

    .invoice-items-table td {
        padding: 11px 12px;
        vertical-align: middle;
        border-color: #ece8e6;
        font-size: 0.9rem;
    }

    .invoice-grand-box {
        background: linear-gradient(135deg, #fff1f2 0%, #ffe4e6 100%);
        border: 1.5px solid #fda4af;
        border-radius: 16px;
        padding: 18px 22px;
    }

    .invoice-footnote {
        background: #f8f7f6;
        border-top: 1px dashed #d6d3d1;
        padding: 16px 32px;
        font-size: 0.78rem;
        color: #57534e;
    }

    .timer-box {
        background: linear-gradient(135deg, #141720 0%, #1f2432 100%);
        padding: 18px 22px;
        border-radius: 18px;
        text-align: center;
        border: 1.5px solid rgba(255, 46, 0, 0.45);
        color: #fff;
    }

    .timer-text {
        font-size: 2rem;
        font-weight: 800;
        font-family: var(--font-mono);
        color: #fbbf24;
        letter-spacing: 2px;
    }

    .qris-box {
        border: 2px solid #e5e7eb;
        padding: 14px;
        border-radius: 16px;
        text-align: center;
        background: #fff;
        display: inline-block;
    }

    .qris-img {
        width: 190px;
        height: 190px;
        object-fit: contain;
    }

    /* =======================================================
       OFFICIAL FULL-COLOR A4 PRINT RULES
       ======================================================= */
    @media print {
        @page {
            size: A4 portrait;
            margin: 12mm;
        }

        * {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
            color-adjust: exact !important;
        }

        html, body {
            background: #ffffff !important;
            padding: 0 !important;
            margin: 0 !important;
            width: 100% !important;
            max-width: 100% !important;
            font-size: 11px !important;
            color: #111827 !important;
        }

        .partku-nav-wrapper,
        header,
        nav,
        .partku-bottom-bar,
        .partku-footer,
        footer,
        .wa-float,
        .chat-floating-btn,
        .chat-popup-box,
        .partku-grain-overlay,
        .partku-toast-stack,
        .partku-overlay-backdrop,
        .partku-cmdk-dialog,
        .partku-side-drawer,
        .partku-bottom-sheet,
        .partku-popover,
        .no-print,
        .timer-box,
        .alert {
            display: none !important;
        }

        main, .container, .invoice-shell {
            width: 100% !important;
            max-width: 100% !important;
            padding: 0 !important;
            margin: 0 !important;
        }

        .invoice-doc {
            box-shadow: none !important;
            border: 1px solid #d6d3d1 !important;
            border-radius: 10px !important;
            width: 100% !important;
            page-break-inside: avoid;
        }

        .invoice-corp-header {
            padding: 18px 22px !important;
        }

        .invoice-corp-header .row {
            display: flex !important;
            flex-wrap: nowrap !important;
        }

        .invoice-corp-header .invoice-col-brand {
            width: 58.333333% !important;
            flex: 0 0 auto !important;
        }

        .invoice-corp-header .invoice-col-meta {
            width: 41.666667% !important;
            flex: 0 0 auto !important;
            text-align: right !important;
        }

        .invoice-body-pad {
            padding: 18px 22px !important;
        }

        .invoice-footnote {
            padding: 12px 22px !important;
        }

        .table-responsive {
            overflow: visible !important;
        }
    }
</style>
@endpush

@section('content')
@php
    $normStatus = \App\Enums\OrderStatus::normalize((string) $order->status);
    $isPaidOrBeyond = in_array($normStatus->value, ['paid', 'packed', 'shipped', 'completed'], true);

    $statusBadge = match ($normStatus->value) {
        'pending'   => ['label' => 'BELUM BAYAR (PENDING)', 'bg' => '#fef3c7', 'color' => '#92400e', 'border' => '#f59e0b'],
        'paid'      => ['label' => 'LUNAS (PAID)', 'bg' => '#dcfce7', 'color' => '#166534', 'border' => '#22c55e'],
        'packed'    => ['label' => 'LUNAS • SEDANG DIKEMAS', 'bg' => '#dbeafe', 'color' => '#1e40af', 'border' => '#3b82f6'],
        'shipped'   => ['label' => 'LUNAS • SEDANG DIKIRIM', 'bg' => '#cffafe', 'color' => '#155e75', 'border' => '#06b6d4'],
        'completed' => ['label' => 'LUNAS • TRANSAKSI SELESAI', 'bg' => '#d1fae5', 'color' => '#065f46', 'border' => '#10b981'],
        'returned'  => ['label' => 'PENGEMBALIAN (RETUR)', 'bg' => '#e5e7eb', 'color' => '#374151', 'border' => '#9ca3af'],
        'cancelled' => ['label' => 'DIBATALKAN (CANCELLED)', 'bg' => '#fee2e2', 'color' => '#991b1b', 'border' => '#ef4444'],
        default     => ['label' => strtoupper($order->status), 'bg' => '#f3f4f6', 'color' => '#1f2937', 'border' => '#9ca3af'],
    };

    $subtotal = $order->items->sum(function ($item) {
        return ($item->price_snapshot ?? $item->price) * $item->qty;
    });
    $discount = max(0, $subtotal + $order->shipping_cost - $order->total_amount);
@endphp

<div class="container py-4 py-md-5">
    <div class="invoice-shell">

        {{-- Screen-only Success Banner --}}
        <div class="text-center mb-4 no-print">
            <span class="m3-chip mb-2">
                <i class="bi {{ $isPaidOrBeyond ? 'bi-patch-check-fill text-success' : 'bi-receipt-cutoff text-danger' }}"></i>
                {{ $isPaidOrBeyond ? 'PEMBAYARAN TERVERIFIKASI' : 'INVOICE RESMI PARTKU' }}
            </span>
            <h2 class="fw-black mb-1">
                {{ $normStatus->value === 'pending' ? 'Pesanan Berhasil Dibuat!' : 'Detail Faktur Resmi Pesanan' }}
            </h2>
            <p class="text-muted small mb-0">Terima kasih telah berbelanja di PartKu, <strong>{{ $order->customer_name }}</strong>.</p>
        </div>

        {{-- Screen-only Countdown Timer for Pending --}}
        @if($normStatus->value === 'pending')
            <div class="timer-box mb-4 no-print">
                <div class="small fw-bold text-uppercase opacity-75 mb-1">Selesaikan Pembayaran Dalam</div>
                <div id="countdown" class="timer-text">Memuat...</div>
            </div>
        @endif

        {{-- =======================================================
             OFFICIAL CORPORATE INVOICE DOCUMENT
             ======================================================= --}}
        <div class="invoice-doc">
            <div class="invoice-corp-header">
                <div class="row align-items-center g-3">
                    <div class="col-12 col-sm-7 invoice-col-brand">
                        <div class="d-flex align-items-center gap-3 mb-2">
                            <div class="bg-white rounded-3 p-1 d-inline-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                                <img src="{{ asset('images/honda-logo.png') }}" alt="PartKu" style="max-width: 100%; max-height: 100%; object-fit: contain;">
                            </div>
                            <div>
                                <div class="font-display fw-black fs-4 lh-1">PART<span style="color: #fbbf24;">KU</span> INDONESIA</div>
                                <div class="small opacity-75">Honda Genuine Parts &amp; Workshop Center</div>
                            </div>
                        </div>
                        <div class="small opacity-75 lh-sm mt-2">
                            Jl. Raya Gamer, Kec. Pekalongan Timur, Kota Pekalongan, Jawa Tengah 51123<br>
                            Telp/WA: 0821-2962-6596 &bull; Email: halo@partku.id &bull; Web: partku.id
                        </div>
                    </div>
                    <div class="col-12 col-sm-5 text-start text-sm-end invoice-col-meta">
                        <div class="small text-uppercase fw-bold opacity-75" style="letter-spacing: 0.1em;">INVOICE RESMI</div>
                        <div class="fs-5 fw-black font-mono-tech text-warning my-1">{{ $order->order_number }}</div>
                        <div class="small opacity-75 mb-2">{{ $order->created_at->format('d F Y, H:i') }} WIB</div>
                        <span class="d-inline-block px-3 py-1 rounded-pill fw-bold"
                              style="background: {{ $statusBadge['bg'] }}; color: {{ $statusBadge['color'] }}; border: 1.5px solid {{ $statusBadge['border'] }}; font-size: 0.72rem; letter-spacing: 0.04em;">
                            {{ $statusBadge['label'] }}
                        </span>
                    </div>
                </div>
            </div>
            <div class="invoice-corp-accent"></div>

            <div class="p-4 p-md-5 invoice-body-pad">
                {{-- Buyer & Logistics Info --}}
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <div class="invoice-meta-box">
                            <div class="small text-uppercase fw-bold text-danger mb-2" style="letter-spacing: 0.06em;">
                                <i class="bi bi-person-vcard me-1"></i> Ditagihkan &amp; Dikirim Kepada
                            </div>
                            <div class="fw-bold fs-6 text-dark mb-1">{{ $order->customer_name }}</div>
                            <div class="small text-muted mb-1">
                                <i class="bi bi-telephone me-1"></i> {{ $order->customer_phone }}
                            </div>
                            <div class="small text-muted mb-1">
                                <i class="bi bi-envelope me-1"></i> {{ $order->customer_email }}
                            </div>
                            <div class="small text-dark mt-2">
                                <i class="bi bi-geo-alt-fill text-danger me-1"></i> {{ $order->customer_address }}
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="invoice-meta-box">
                            <div class="small text-uppercase fw-bold text-danger mb-2" style="letter-spacing: 0.06em;">
                                <i class="bi bi-truck me-1"></i> Informasi Pembayaran &amp; Logistik
                            </div>
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="text-muted">Metode Pembayaran</span>
                                <strong class="text-dark">{{ $order->payment_method }}</strong>
                            </div>
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="text-muted">Kurir / Pengiriman</span>
                                <strong class="text-dark">{{ $order->courier_name ?: ($order->shipping_method ?: 'Reguler') }}</strong>
                            </div>
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="text-muted">Nomor Resi</span>
                                <strong class="font-mono-tech text-primary">{{ $order->tracking_number ?: 'Menunggu penerbitan resi' }}</strong>
                            </div>
                            <div class="d-flex justify-content-between small mb-0">
                                <span class="text-muted">Status Pembayaran</span>
                                <strong style="color: {{ $isPaidOrBeyond ? '#15803d' : '#b91c1c' }};">
                                    {{ $isPaidOrBeyond ? 'TERVERIFIKASI LUNAS' : ($normStatus->value === 'cancelled' ? 'DIBATALKAN' : 'MENUNGGU PEMBAYARAN') }}
                                </strong>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Items Table --}}
                <div class="table-responsive rounded-3 border mb-4">
                    <table class="table invoice-items-table mb-0">
                        <thead>
                            <tr>
                                <th style="width: 45px;" class="text-center">No</th>
                                <th style="width: 140px;">Kode / SKU Part</th>
                                <th>Nama Suku Cadang</th>
                                <th style="width: 65px;" class="text-center">Qty</th>
                                <th style="width: 130px;" class="text-end">Harga Satuan</th>
                                <th style="width: 140px;" class="text-end">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($order->items as $idx => $item)
                                @php
                                    $unitPrice = $item->price_snapshot ?? $item->price;
                                    $lineSubtotal = $unitPrice * $item->qty;
                                @endphp
                                <tr>
                                    <td class="text-center text-muted fw-bold">{{ $idx + 1 }}</td>
                                    <td class="font-mono-tech small fw-bold text-danger">{{ $item->product->part_number ?? '-' }}</td>
                                    <td class="fw-semibold text-dark">{{ $item->product_name_snapshot ?? ($item->product->name ?? 'Produk') }}</td>
                                    <td class="text-center fw-bold">{{ $item->qty }}</td>
                                    <td class="text-end text-muted">Rp {{ number_format($unitPrice, 0, ',', '.') }}</td>
                                    <td class="text-end fw-bold text-dark">Rp {{ number_format($lineSubtotal, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Totals Breakdown --}}
                <div class="row justify-content-end g-3">
                    <div class="col-md-6">
                        <div class="p-3 rounded-3 border bg-light small h-100">
                            <div class="fw-bold text-dark mb-1"><i class="bi bi-shield-check text-danger me-1"></i> Garansi &amp; Ketentuan Resmi</div>
                            <p class="text-muted mb-0" style="font-size: 0.78rem;">
                                Seluruh suku cadang dijamin 100% Original Honda Genuine Parts (AHM). Klaim retur diterima maksimal 3x24 jam dengan video unboxing dan segel kemasan utuh.
                            </p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="vstack gap-2 small mb-3">
                            <div class="d-flex justify-content-between">
                                <span class="text-muted">Subtotal Suku Cadang</span>
                                <span class="fw-bold text-dark">Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span class="text-muted">Ongkos Kirim ({{ $order->shipping_method ?: 'Reguler' }})</span>
                                <span class="fw-bold text-dark">Rp {{ number_format($order->shipping_cost, 0, ',', '.') }}</span>
                            </div>
                            @if($discount > 0)
                                <div class="d-flex justify-content-between text-success">
                                    <span class="fw-bold">Diskon Kupon (PARTKU10)</span>
                                    <span class="fw-bold">- Rp {{ number_format($discount, 0, ',', '.') }}</span>
                                </div>
                            @endif
                        </div>

                        <div class="invoice-grand-box d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div>
                                <div class="small fw-bold text-danger text-uppercase">Grand Total</div>
                                <div class="text-muted" style="font-size: 0.72rem;">Sudah termasuk ongkir &amp; diskon</div>
                            </div>
                            <div class="fs-3 fw-black text-danger">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</div>
                        </div>
                    </div>
                </div>

                {{-- Screen-only Payment Instructions & Proof Upload for Pending --}}
                @if($normStatus->value === 'pending')
                    <div class="mt-4 p-4 bg-light border rounded-4 no-print">
                        <h6 class="fw-bold mb-3"><i class="bi bi-info-circle-fill text-primary me-1"></i> Instruksi Pembayaran:</h6>

                        @if($order->payment_method == 'QRIS')
                            <div class="text-center">
                                <p class="small mb-2">Scan QR Code di bawah ini menggunakan aplikasi M-Banking atau E-Wallet.</p>
                                <div class="qris-box">
                                    <img src="{{ asset('images/qris-toko.png') }}" alt="QRIS PartKu" class="qris-img">
                                </div>
                                <p class="small text-muted mt-2 mb-0">Nominal tepat: <strong>Rp {{ number_format($order->total_amount, 0, ',', '.') }}</strong></p>
                            </div>
                        @elseif($order->payment_method == 'Transfer Bank BCA')
                            <p class="small mb-0">Silakan transfer ke rekening <strong>BCA</strong>: No. Rek <strong>1343263515</strong> a/n <strong>Salim</strong></p>
                        @elseif($order->payment_method == 'Transfer Bank BSI')
                            <p class="small mb-0">Silakan transfer ke rekening <strong>BSI</strong>: No. Rek <strong>7186446067</strong> a/n <strong>Salim</strong></p>
                        @elseif($order->payment_method == 'Transfer Bank Seabank')
                            <p class="small mb-0">Silakan transfer ke rekening <strong>Seabank</strong>: No. Rek <strong>901020196918</strong> a/n <strong>Salim</strong></p>
                        @elseif($order->payment_method == 'E-Wallet')
                            <p class="small mb-0">Silakan kirim pembayaran via DANA / OVO / GoPay ke: <strong>082129626596</strong> a/n <strong>Salim</strong></p>
                        @elseif($order->payment_method == 'COD')
                            <p class="small mb-0">Pembayaran dilakukan secara tunai saat pesanan diterima.</p>
                        @endif
                    </div>

                    <div class="mt-3 p-4 bg-white border rounded-4 no-print">
                        <h6 class="fw-bold mb-2"><i class="bi bi-receipt-cutoff text-danger me-1"></i> Bukti Pembayaran Transfer</h6>
                        @if($order->hasPaymentProof())
                            <div class="alert alert-success d-flex flex-wrap align-items-center gap-3 py-2 px-3 mb-2">
                                <i class="bi bi-check-circle-fill fs-4 text-success"></i>
                                <div class="flex-grow-1">
                                    <div class="fw-bold small">Bukti transfer telah berhasil diunggah!</div>
                                    <small class="text-muted">Admin sedang memverifikasi pembayaran Anda.</small>
                                </div>
                                <a href="{{ $order->payment_proof_url }}" target="_blank" class="btn btn-sm btn-outline-success rounded-pill px-3">
                                    <i class="bi bi-eye me-1"></i> Lihat Bukti
                                </a>
                            </div>
                            <details class="mt-2">
                                <summary class="small text-muted" style="cursor: pointer;">Unggah ulang bukti transfer?</summary>
                                <form action="{{ route('order.upload.proof', $order->id) }}" method="POST" enctype="multipart/form-data" class="mt-2">
                                    @csrf
                                    <div class="input-group input-group-sm">
                                        <input type="file" name="payment_proof" class="form-control" accept="image/*" required>
                                        <button type="submit" class="btn btn-danger">Unggah Ulang</button>
                                    </div>
                                </form>
                            </details>
                        @else
                            <p class="small text-muted mb-3">Sudah melakukan transfer? Unggah foto/screenshot struk bukti transfer untuk mempercepat verifikasi.</p>
                            <form action="{{ route('order.upload.proof', $order->id) }}" method="POST" enctype="multipart/form-data">
                                @csrf
                                <div class="mb-3">
                                    <input type="file" name="payment_proof" class="form-control" accept="image/*" required>
                                    <small class="text-muted">Format: JPG, PNG, WEBP (Maks. 3MB)</small>
                                </div>
                                <button type="submit" class="btn btn-danger rounded-pill w-100 fw-bold py-2">
                                    <i class="bi bi-upload me-1"></i> Unggah Bukti Pembayaran
                                </button>
                            </form>
                        @endif
                    </div>

                    <div class="mt-3 no-print">
                        @php
                            $waNumber = '6282129626596';
                            $waMessage = urlencode('Halo Admin PartKu, saya mau konfirmasi pembayaran untuk pesanan ' . $order->order_number . ' sebesar Rp ' . number_format($order->total_amount, 0, ',', '.') . '.');
                        @endphp
                        <a href="https://wa.me/{{ $waNumber }}?text={{ $waMessage }}" target="_blank" rel="noopener" class="btn btn-success rounded-pill w-100 fw-bold py-2">
                            <i class="bi bi-whatsapp me-1"></i> Konfirmasi via WhatsApp
                        </a>
                    </div>
                @endif
            </div>

            {{-- Official Corporate Footnote --}}
            <div class="invoice-footnote d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
                <div>
                    <strong>Validasi Sistem:</strong> Dokumen invoice ini diterbitkan secara elektronik oleh sistem resmi <strong>PT PartKu Indonesia</strong> dan sah tanpa tanda tangan basah.
                </div>
                <div class="font-mono-tech text-nowrap">
                    Dicetak: {{ now()->format('d/m/Y H:i') }} WIB
                </div>
            </div>
        </div>

        {{-- Screen-only Action Buttons --}}
        <div class="d-flex flex-column flex-sm-row gap-2 no-print mt-4">
            <a href="{{ auth()->check() && auth()->user()->role === 'admin' ? route('admin.orders.index') : route('order.track') }}" class="btn btn-outline-dark rounded-pill flex-fill py-2 fw-bold">
                <i class="bi bi-arrow-left me-1"></i> {{ auth()->check() && auth()->user()->role === 'admin' ? 'Kembali ke Transaksi' : 'Lihat Daftar Pesanan' }}
            </a>
            @if($normStatus->value === 'shipped')
                <form action="{{ route('order.confirm.received', $order->id) }}" method="POST" class="flex-fill m-0" onsubmit="return confirm('Konfirmasi bahwa pesanan sudah diterima dengan baik?')">
                    @csrf
                    <button type="submit" class="btn btn-success rounded-pill w-100 py-2 fw-bold">
                        <i class="bi bi-check2-circle me-1"></i> Pesanan Diterima
                    </button>
                </form>
            @endif
            <button type="button" onclick="window.print()" class="btn btn-danger rounded-pill flex-fill py-2 fw-bold">
                <i class="bi bi-printer-fill me-1"></i> Cetak Invoice Resmi (A4)
            </button>
        </div>

    </div>
</div>

@if($normStatus->value === 'pending')
    @push('scripts')
    <script>
        var countDownDate = new Date("{{ $order->created_at->addHours(24)->toIso8601String() }}").getTime();
        var x = setInterval(function() {
            var now = new Date().getTime();
            var distance = countDownDate - now;
            var el = document.getElementById("countdown");
            if (!el) return;

            if (distance < 0) {
                clearInterval(x);
                el.innerHTML = "WAKTU HABIS";
                el.style.color = "#ef4444";
                return;
            }
            var hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
            var minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
            var seconds = Math.floor((distance % (1000 * 60)) / 1000);
            el.innerHTML = hours + "j " + minutes + "m " + seconds + "s";
        }, 1000);
    </script>
    @endpush
@endif
@endsection
