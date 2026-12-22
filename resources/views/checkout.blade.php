@extends('layouts.app')

@section('title', 'Checkout')

@push('styles')
<style>
    .payment-option {
        border: 1px solid var(--md-outline);
        border-radius: 16px;
        padding: 14px 16px;
        margin-bottom: 10px;
        cursor: pointer;
        background: #fff;
        transition: all 0.2s ease;
    }
    .payment-option:hover {
        border-color: var(--md-primary);
        background: #fff9f9;
    }
</style>
@endpush

@section('content')
<div class="container py-5">
    <div class="mb-4">
        <span class="m3-chip mb-2">SECURE CHECKOUT</span>
        <h1 class="display-6 fw-black mb-0">Checkout Pesanan</h1>
    </div>

    {{-- Progress Indicator --}}
    <div class="d-flex justify-content-center mb-4">
        <div class="glass-panel rounded-pill px-3 px-sm-4 py-2 d-inline-flex flex-wrap justify-content-center align-items-center gap-2 gap-sm-3 small">
            <span class="fw-bold text-danger"><span class="badge bg-danger rounded-circle me-1">1</span> Pengiriman</span>
            <i class="bi bi-chevron-right text-muted"></i>
            <span class="text-muted"><span class="badge bg-secondary rounded-circle me-1">2</span> Pembayaran</span>
            <i class="bi bi-chevron-right text-muted"></i>
            <span class="text-muted"><span class="badge bg-secondary rounded-circle me-1">3</span> Selesai</span>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger rounded-4 glass-panel">
            <ul class="mb-0 small">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('checkout.process') }}" method="POST">
        @csrf
        <div class="row g-4">
            <div class="col-lg-7">
                <div class="glass-panel rounded-4 p-4 mb-4">
                    <h5 class="fw-black mb-3"><i class="bi bi-person-lines-fill text-danger me-2"></i>Informasi Pengiriman</h5>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Nama Lengkap <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control rounded-3" value="{{ old('name', auth()->user()->name ?? '') }}" required>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Alamat Email <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control rounded-3" value="{{ old('email', auth()->user()->email ?? '') }}" placeholder="budi@gmail.com" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Nomor WhatsApp <span class="text-danger">*</span></label>
                            <input type="text" name="phone" class="form-control rounded-3" value="{{ old('phone') }}" placeholder="081234567890" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Alamat Lengkap <span class="text-danger">*</span></label>
                        <textarea name="address" id="address_input" rows="3" class="form-control rounded-3" placeholder="Jalan, RT/RW, Kelurahan, Kecamatan, Kota, Kode Pos" required>{{ old('address') }}</textarea>
                    </div>

                    <div class="mb-3">
                        <label for="shipping_method" class="form-label small fw-bold">Metode Pengiriman <span class="text-danger">*</span></label>
                        <select name="shipping_method" id="shipping_method" class="form-select rounded-3" required onchange="updateTotal()">
                            @foreach(\App\Services\OrderService::SHIPPING_RATES as $method => $rate)
                                <option value="{{ $method }}" {{ old('shipping_method') === $method ? 'selected' : '' }}>
                                    {{ $method }} ({{ $rate > 0 ? 'Rp ' . number_format($rate, 0, ',', '.') : 'Gratis / Rp 0' }})
                                </option>
                            @endforeach
                        </select>
                        <small class="text-muted">Ongkos kirim dihitung &amp; diverifikasi otomatis di server.</small>
                    </div>

                    <div class="mb-0">
                        <label class="form-label small fw-bold">Catatan (Opsional)</label>
                        <textarea name="notes" rows="2" class="form-control rounded-3" placeholder="Contoh: Tolong dibungkus bubble wrap">{{ old('notes') }}</textarea>
                    </div>
                </div>

                <div class="glass-panel rounded-4 p-4">
                    <h5 class="fw-black mb-3"><i class="bi bi-wallet2 text-danger me-2"></i>Metode Pembayaran</h5>

                    <label class="payment-option d-flex align-items-center justify-content-between">
                        <div>
                            <div class="fw-bold text-danger">QRIS (Semua E-Wallet &amp; M-Banking)</div>
                            <small class="text-muted">Scan QR Code otomatis</small>
                        </div>
                        <input class="form-check-input" type="radio" name="payment" value="QRIS" required checked>
                    </label>

                    <label class="payment-option d-flex align-items-center justify-content-between">
                        <div>
                            <div class="fw-bold">Transfer Bank BCA</div>
                            <small class="text-muted">No. Rek: <strong>1343263515</strong> a/n Salim</small>
                        </div>
                        <input class="form-check-input" type="radio" name="payment" value="Transfer Bank BCA">
                    </label>

                    <label class="payment-option d-flex align-items-center justify-content-between">
                        <div>
                            <div class="fw-bold">Transfer Bank BSI</div>
                            <small class="text-muted">No. Rek: <strong>7186446067</strong> a/n Salim</small>
                        </div>
                        <input class="form-check-input" type="radio" name="payment" value="Transfer Bank BSI">
                    </label>

                    <label class="payment-option d-flex align-items-center justify-content-between">
                        <div>
                            <div class="fw-bold">Transfer Bank Seabank</div>
                            <small class="text-muted">No. Rek: <strong>901020196918</strong> a/n Salim</small>
                        </div>
                        <input class="form-check-input" type="radio" name="payment" value="Transfer Bank Seabank">
                    </label>

                    <label class="payment-option d-flex align-items-center justify-content-between mb-0">
                        <div>
                            <div class="fw-bold">DANA / OVO / GoPay</div>
                            <small class="text-muted">No. HP: <strong>082129626596</strong> a/n Salim</small>
                        </div>
                        <input class="form-check-input" type="radio" name="payment" value="E-Wallet">
                    </label>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="glass-panel rounded-4 p-4 sticky-top" style="top: 94px;">
                    <h5 class="fw-black mb-4">Ringkasan Pesanan</h5>

                    @php
                        $cart = session('cart', []);
                        $total = 0;
                        $totalItems = 0;
                    @endphp

                    <div style="max-height: 280px; overflow-y: auto;">
                        @foreach ($cart as $key => $item)
                            @php
                                if (is_array($item)) {
                                    $productId = $item['product_id'];
                                    $qty = (int) $item['qty'];
                                    $variantId = $item['variant_id'] ?? null;
                                } else {
                                    $productId = $key;
                                    $qty = (int) $item;
                                    $variantId = null;
                                }
                                $p = \App\Models\Product::find($productId);
                                $variant = $variantId ? \App\Models\ProductVariant::find($variantId) : null;
                                $itemPrice = $variant ? $variant->price : ($p ? $p->price : 0);
                                $subtotal = $itemPrice * $qty;
                                $total += $subtotal;
                                $totalItems += $qty;
                            @endphp
                            @if ($p)
                                <div class="d-flex align-items-center mb-3">
                                    <img src="{{ $p->image_url }}" style="width: 48px; height: 48px; object-fit: contain;" class="me-3 border rounded-3 bg-white p-1" alt="{{ $p->name }}">
                                    <div class="flex-grow-1">
                                        <div class="fw-bold small">{{ Str::limit($p->name, 34) }}</div>
                                        @if($variant)
                                            <span class="badge bg-dark rounded-pill">{{ $variant->name }}</span><br>
                                        @endif
                                        <small class="text-muted">{{ $qty }} x Rp {{ number_format($itemPrice, 0, ',', '.') }}</small>
                                    </div>
                                    <div class="fw-bold small">Rp {{ number_format($subtotal, 0, ',', '.') }}</div>
                                </div>
                            @endif
                        @endforeach
                    </div>

                    <hr class="opacity-25">

                    <div class="mb-3">
                        <label class="form-label fw-bold small text-muted">Punya Kode Promo?</label>
                        <div class="input-group">
                            <input type="text" name="coupon" id="coupon_input" class="form-control rounded-start-pill" placeholder="Contoh: PARTKU10" value="{{ old('coupon') }}" oninput="updateTotal()">
                            <button type="button" class="btn btn-outline-dark rounded-end-pill px-3 small fw-bold" onclick="updateTotal()">Cek</button>
                        </div>
                        <small id="coupon_feedback" class="d-block mt-1"></small>
                    </div>

                    <div class="d-flex justify-content-between mb-2 small text-muted">
                        <span>Total Item</span>
                        <span class="fw-bold text-dark">{{ $totalItems }} pcs</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2 small text-muted">
                        <span>Subtotal Produk</span>
                        <span class="fw-bold text-dark">Rp {{ number_format($total, 0, ',', '.') }}</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2 small text-success d-none" id="discount_row">
                        <span>Diskon (PARTKU10)</span>
                        <span class="fw-bold" id="discount_display">- Rp 0</span>
                    </div>
                    <div class="d-flex justify-content-between mb-3 small text-muted">
                        <span>Ongkos Kirim</span>
                        <span class="fw-bold text-dark" id="shipping_display">Rp 0</span>
                    </div>

                    <hr class="opacity-25">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="fw-bold">Total Bayar</span>
                        <span class="fs-4 fw-black text-danger" id="grand_total_display">Rp {{ number_format($total, 0, ',', '.') }}</span>
                    </div>

                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="terms" id="checkout_terms" required>
                        <label class="form-check-label small text-muted" for="checkout_terms">
                            Saya menyetujui
                            <button type="button" class="btn btn-link btn-sm p-0 text-danger fw-semibold align-baseline" onclick="window.openBottomSheet && window.openBottomSheet('checkoutLegalSheet')">Kebijakan Privasi &amp; Syarat Ketentuan</button>.
                        </label>
                    </div>

                    <button type="submit" class="btn btn-danger rounded-pill w-100 py-3 fw-bold">
                        Buat Pesanan <i class="bi bi-arrow-right ms-1"></i>
                    </button>

                    <div class="text-center mt-3">
                        <a href="{{ route('cart.index') }}" class="text-decoration-none text-muted small">
                            <i class="bi bi-arrow-left"></i> Kembali ke Keranjang
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

{{-- Bottom Sheet: Legal Summary at Checkout --}}
<div class="partku-bottom-sheet glass-panel" id="checkoutLegalSheet" role="dialog" aria-modal="true" aria-label="Ringkasan Legal Checkout">
    <div class="sheet-handle"></div>
    <div class="p-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold mb-0">Ringkasan Kebijakan &amp; Ketentuan</h5>
            <button type="button" class="btn btn-sm btn-light border rounded-circle" onclick="window.closeBottomSheet && window.closeBottomSheet('checkoutLegalSheet')">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
        <p class="small text-muted">
            Data pengiriman Anda dilindungi sesuai UU PDP dan hanya diteruskan ke kurir terkait. Pesanan berlaku selama 24 jam sebelum dibatalkan otomatis oleh sistem.
        </p>
        <div class="d-flex gap-2">
            <a href="{{ route('kebijakan') }}" target="_blank" class="btn btn-outline-dark btn-sm rounded-pill px-3">Kebijakan Privasi Lengkap</a>
            <a href="{{ route('syarat') }}" target="_blank" class="btn btn-outline-danger btn-sm rounded-pill px-3">Syarat &amp; Ketentuan Lengkap</a>
        </div>
    </div>
</div>

@push('scripts')
<script>
    const SERVER_SHIPPING_RATES = @json(\App\Services\OrderService::SHIPPING_RATES);

    function updateTotal() {
        const select = document.getElementById('shipping_method');
        const methodKey = (select.value || '').split('|')[0].trim();
        const cost = parseInt(SERVER_SHIPPING_RATES[methodKey] ?? 0, 10);
        const subtotal = {{ $total }};

        const couponInput = document.getElementById('coupon_input');
        const couponCode = couponInput ? couponInput.value.trim().toUpperCase() : '';
        const discountRow = document.getElementById('discount_row');
        const discountDisplay = document.getElementById('discount_display');
        const couponFeedback = document.getElementById('coupon_feedback');

        let discount = 0;
        if (couponCode === 'PARTKU10') {
            discount = Math.round(subtotal * 0.10);
            if (discountRow) discountRow.classList.remove('d-none');
            if (couponFeedback) {
                couponFeedback.className = 'd-block mt-1 text-success fw-semibold';
                couponFeedback.textContent = 'Voucher PARTKU10 aktif: Hemat 10%!';
            }
        } else {
            if (discountRow) discountRow.classList.add('d-none');
            if (couponFeedback) {
                couponFeedback.className = 'd-block mt-1 text-muted';
                couponFeedback.textContent = couponCode ? 'Kode promo tidak dikenali.' : '';
            }
        }

        const grandTotal = Math.max(0, (subtotal - discount) + cost);
        const formatter = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 });

        document.getElementById('shipping_display').innerText = formatter.format(cost);
        if (discountDisplay) discountDisplay.innerText = '- ' + formatter.format(discount);
        document.getElementById('grand_total_display').innerText = formatter.format(grandTotal);
    }

    document.addEventListener('DOMContentLoaded', updateTotal);
</script>
@endpush
@endsection
