@extends('layouts.admin')

@section('title', 'Penjualan / Transaksi')

@push('styles')
<style>
    .status-pill {
        border-radius: 50rem;
        padding: 6px 14px;
        font-size: 0.82rem;
        font-weight: 600;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: all 0.2s;
    }
    .status-pill.active {
        box-shadow: 0 2px 6px rgba(0,0,0,0.15);
    }
    .table th { background: #f8f9fa; font-size: 0.85rem; color: #555; text-transform: uppercase; letter-spacing: 0.5px; }
    .table td { font-size: 0.88rem; vertical-align: middle; }
</style>
@endpush

@section('content')
<div class="container-fluid px-0">

    {{-- HEADER & STATS PILLS --}}
    <div class="d-flex flex-wrap gap-2 mb-4">
        <a href="{{ route('admin.orders.index') }}" class="status-pill {{ !request('status') || request('status') == 'all' ? 'btn btn-dark active' : 'btn btn-outline-secondary' }}">
            Semua <span class="badge bg-secondary ms-1">{{ $statusCounts['all'] }}</span>
        </a>
        <a href="{{ route('admin.orders.index', array_merge(request()->query(), ['status' => 'pending'])) }}" class="status-pill {{ request('status') == 'pending' ? 'btn btn-warning text-dark active' : 'btn btn-outline-warning text-dark' }}">
            Pending <span class="badge bg-dark ms-1">{{ $statusCounts['pending'] }}</span>
        </a>
        <a href="{{ route('admin.orders.index', array_merge(request()->query(), ['status' => 'paid'])) }}" class="status-pill {{ request('status') == 'paid' ? 'btn btn-success active' : 'btn btn-outline-success' }}">
            Lunas <span class="badge bg-light text-dark ms-1">{{ $statusCounts['paid'] }}</span>
        </a>
        <a href="{{ route('admin.orders.index', array_merge(request()->query(), ['status' => 'packed'])) }}" class="status-pill {{ request('status') == 'packed' ? 'btn btn-primary active' : 'btn btn-outline-primary' }}">
            Dikemas <span class="badge bg-light text-dark ms-1">{{ $statusCounts['packed'] }}</span>
        </a>
        <a href="{{ route('admin.orders.index', array_merge(request()->query(), ['status' => 'shipped'])) }}" class="status-pill {{ request('status') == 'shipped' ? 'btn btn-info text-dark active' : 'btn btn-outline-info text-dark' }}">
            Dikirim <span class="badge bg-dark ms-1">{{ $statusCounts['shipped'] }}</span>
        </a>
        <a href="{{ route('admin.orders.index', array_merge(request()->query(), ['status' => 'completed'])) }}" class="status-pill {{ request('status') == 'completed' ? 'btn btn-success active' : 'btn btn-outline-success' }}">
            Selesai <span class="badge bg-light text-dark ms-1">{{ $statusCounts['completed'] }}</span>
        </a>
        <a href="{{ route('admin.orders.index', array_merge(request()->query(), ['status' => 'cancelled'])) }}" class="status-pill {{ request('status') == 'cancelled' ? 'btn btn-danger active' : 'btn btn-outline-danger' }}">
            Batal <span class="badge bg-light text-dark ms-1">{{ $statusCounts['cancelled'] }}</span>
        </a>
    </div>

    {{-- KARTU FILTER & PENCARIAN --}}
    <div class="card border-0 shadow-sm p-4 mb-4" style="border-radius: 10px;">
        <form action="{{ route('admin.orders.index') }}" method="GET" class="row g-3 align-items-end">
            <input type="hidden" name="status" value="{{ request('status', 'all') }}">

            <div class="col-md-4">
                <label class="form-label small fw-bold text-muted">Cari Transaksi</label>
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="No. Order, Nama, Email, Telp..." value="{{ request('search') }}">
                </div>
            </div>

            <div class="col-md-3">
                <label class="form-label small fw-bold text-muted">Dari Tanggal</label>
                <input type="date" name="start_date" class="form-control" value="{{ request('start_date') }}">
            </div>

            <div class="col-md-3">
                <label class="form-label small fw-bold text-muted">Sampai Tanggal</label>
                <input type="date" name="end_date" class="form-control" value="{{ request('end_date') }}">
            </div>

            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-danger w-100 fw-bold">
                    <i class="bi bi-funnel"></i> Filter
                </button>
                @if(request()->hasAny(['search', 'start_date', 'end_date']) || (request('status') && request('status') !== 'all'))
                    <a href="{{ route('admin.orders.index') }}" class="btn btn-outline-secondary" title="Reset Filter">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- TABEL TRANSAKSI --}}
    <div class="card border-0 shadow-sm p-4" style="border-radius: 10px;">
        <div class="table-responsive">
            <table class="table table-hover border align-middle mb-0">
                <thead>
                    <tr>
                        <th>No. Order & Tanggal</th>
                        <th>Pembeli</th>
                        <th>Item Barang</th>
                        <th>Total Bayar</th>
                        <th>Status</th>
                        <th width="210">Ubah Status / Resi</th>
                        <th width="70" class="text-center">Invoice</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($orders as $order)
                    <tr>
                        <td>
                            <strong class="text-dark">{{ $order->order_number }}</strong>
                            <div class="text-muted small">
                                <i class="bi bi-clock me-1"></i>{{ $order->created_at->format('d M Y, H:i') }}
                            </div>
                        </td>
                        <td>
                            <div class="fw-bold">{{ $order->customer_name }}</div>
                            <small class="text-muted d-block">{{ $order->customer_phone }}</small>
                            <small class="text-muted">{{ $order->customer_email }}</small>
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border">{{ $order->items->count() }} item</span>
                            <div class="small text-muted mt-1 text-truncate" style="max-width: 220px;">
                                @foreach($order->items as $it)
                                    <div>• {{ $it->product_name_snapshot ?? ($it->product->name ?? 'Produk') }} ({{ $it->qty }}x)</div>
                                @endforeach
                            </div>
                        </td>
                        <td>
                            <span class="text-danger fw-bold fs-6">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</span>
                            <div class="small text-muted">{{ $order->payment_method }}</div>
                            @if($order->payment_proof)
                                <div class="mt-1">
                                    <button type="button" 
                                        onclick="showProofModal('{{ route('order.proof.show', $order->id) }}', '{{ $order->order_number }}', '{{ $order->customer_name }}', 'Rp {{ number_format($order->total_amount, 0, ',', '.') }}')" 
                                        class="btn btn-xs btn-outline-success py-0 px-2 fw-bold" 
                                        style="font-size: 0.75rem;" 
                                        title="Klik untuk membuka & verifikasi bukti transfer">
                                        <i class="bi bi-image me-1"></i>Lihat Bukti
                                    </button>
                                </div>
                            @elseif($order->status === 'pending')
                                <div class="mt-1">
                                    <span class="badge bg-secondary bg-opacity-10 text-muted border border-secondary-subtle py-1 px-2" style="font-size: 0.72rem;">Belum ada bukti</span>
                                </div>
                            @endif
                        </td>
                        <td>
                            @if($order->status == 'pending')
                                <span class="badge bg-warning text-dark"><i class="bi bi-hourglass-split me-1"></i>PENDING</span>
                            @elseif($order->status == 'paid')
                                <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>PAID</span>
                            @elseif($order->status == 'packed')
                                <span class="badge bg-primary"><i class="bi bi-box-seam me-1"></i>PACKED</span>
                            @elseif(in_array($order->status, ['shipped', 'dikirim']))
                                <span class="badge bg-info text-dark"><i class="bi bi-truck me-1"></i>SHIPPED</span>
                                @if($order->tracking_number)
                                    <div class="small text-muted mt-1 font-monospace">Resi: {{ $order->tracking_number }}</div>
                                @endif
                            @elseif(in_array($order->status, ['completed', 'selesai']))
                                <span class="badge bg-success"><i class="bi bi-patch-check-fill me-1"></i>COMPLETED</span>
                            @elseif($order->status == 'cancelled')
                                <span class="badge bg-danger"><i class="bi bi-x-circle me-1"></i>CANCELLED</span>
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
                                    @if($order->tracking_number)
                                        <small class="font-monospace text-dark d-block mt-1">Resi: {{ $order->tracking_number }}</small>
                                    @endif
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
                                        <div class="input-group input-group-sm">
                                            <input type="text" name="tracking_number" class="form-control" placeholder="No. Resi" value="{{ $order->tracking_number }}">
                                            <button type="submit" class="btn btn-danger" title="Simpan Status"><i class="bi bi-save"></i></button>
                                        </div>
                                    </div>
                                </form>
                            @endif
                        </td>
                        <td class="text-center">
                            <a href="{{ route('admin.order.invoice', $order->id) }}" class="btn btn-sm btn-outline-dark" target="_blank" title="Cetak / Lihat Invoice">
                                <i class="bi bi-printer"></i>
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-5">
                            <i class="bi bi-inbox fs-1 d-block mb-2 text-secondary"></i>
                            Tidak ada transaksi ditemukan pada filter ini.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- PAGINATION --}}
        @if($orders->hasPages())
            <div class="mt-4 d-flex justify-content-end">
                {{ $orders->links() }}
            </div>
        @endif
    </div>

</div>

{{-- MODAL PREVIEW BUKTI TRANSFER --}}
<div class="modal fade" id="proofPreviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow-lg border-0 rounded-4">
            <div class="modal-header border-bottom py-3">
                <div>
                    <h6 class="modal-title fw-bold mb-0" id="proofModalTitle">Bukti Transfer Pembayaran</h6>
                    <small class="text-muted" id="proofModalSubtitle"></small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center p-3 bg-light">
                <div id="proofLoading" class="py-4">
                    <div class="spinner-border text-danger" role="status"></div>
                    <div class="small text-muted mt-2">Memuat gambar bukti...</div>
                </div>
                <img id="proofModalImg" src="" alt="Bukti Transfer" class="img-fluid rounded border shadow-sm d-none" style="max-height: 480px; object-fit: contain; width: 100%;" onload="document.getElementById('proofLoading').classList.add('d-none'); this.classList.remove('d-none');" onerror="this.classList.add('d-none'); document.getElementById('proofLoading').innerHTML = '<div class=\'alert alert-warning mb-0 small\'>Gagal memuat gambar bukti transfer. File mungkin telah dipindahkan atau dihapus.</div>';">
            </div>
            <div class="modal-footer border-top py-2 d-flex justify-content-between">
                <a id="proofModalDirectLink" href="#" target="_blank" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-box-arrow-up-right me-1"></i> Buka Ukuran Penuh
                </a>
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
function showProofModal(url, orderNumber, customer, total) {
    document.getElementById('proofModalTitle').textContent = 'Bukti Transfer #' + orderNumber;
    document.getElementById('proofModalSubtitle').textContent = customer + ' • ' + total;
    document.getElementById('proofModalImg').classList.add('d-none');
    document.getElementById('proofLoading').classList.remove('d-none');
    document.getElementById('proofModalImg').src = url;
    document.getElementById('proofModalDirectLink').href = url;
    
    const myModal = new bootstrap.Modal(document.getElementById('proofPreviewModal'));
    myModal.show();
}
</script>
@endpush
@endsection
