@extends('layouts.admin')
@section('title', 'Kelola Produk & Inventori')

@push('styles')
<style>
    .inv-summary-card {
        border-radius: 12px;
        border: 1px solid #e9ecef;
        background: #fff;
        padding: 16px 18px;
        cursor: pointer;
        transition: all 0.2s;
        text-decoration: none;
        color: inherit;
        display: block;
    }
    .inv-summary-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 18px rgba(0,0,0,0.08);
        border-color: #dc3545;
    }
    .inv-summary-card.active-card {
        border-color: #dc3545;
        box-shadow: 0 0 0 2px rgba(220,53,69,0.2);
    }
    .blink-dot {
        display: inline-block;
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: #dc3545;
        animation: pulseDot 1.4s infinite;
    }
    @keyframes pulseDot {
        0%, 100% { opacity: 1; transform: scale(1); }
        50% { opacity: 0.4; transform: scale(1.3); }
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-0">
    {{-- Header --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h3 class="fw-bold mb-1">Katalog Produk &amp; Analitik Inventori</h3>
            <p class="text-muted small mb-0">Kelola produk, foto anti-hilang, stok masuk, stok menipis, dan status pergerakan barang.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-outline-dark fw-bold" data-bs-toggle="modal" data-bs-target="#inventoryAnalyticsModal">
                <i class="bi bi-bar-chart-line-fill text-danger me-1"></i> Rincian Pergerakan Stok
            </button>
            <a href="{{ route('admin.products.create') }}" class="btn btn-danger fw-bold">
                <i class="bi bi-plus-lg me-1"></i> Tambah Produk Baru
            </a>
        </div>
    </div>

    {{-- KARTU RINGKASAN TOTAL PRODUK (BISA DIKLIK) --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="inv-summary-card shadow-sm" data-bs-toggle="modal" data-bs-target="#inventoryAnalyticsModal" title="Klik untuk melihat rincian lengkap inventori">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="small text-muted fw-semibold text-uppercase">Total Produk</div>
                        <div class="fs-3 fw-bold text-dark">{{ $inventory['total_products'] }}</div>
                    </div>
                    <span class="badge bg-dark-subtle text-dark rounded-pill p-2"><i class="bi bi-box-seam-fill fs-5"></i></span>
                </div>
                <div class="small text-danger fw-semibold mt-1"><i class="bi bi-cursor-fill me-1"></i>Klik lihat rincian lengkap</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="inv-summary-card shadow-sm" onclick="filterByStock('low')">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="small text-muted fw-semibold text-uppercase">Stok Menipis (&lt; 5)</div>
                        <div class="fs-3 fw-bold text-danger">{{ $inventory['low_stock_count'] }}</div>
                    </div>
                    <span class="badge bg-danger bg-opacity-10 text-danger rounded-pill p-2"><i class="bi bi-exclamation-triangle-fill fs-5"></i></span>
                </div>
                <div class="small text-muted mt-1">{{ $inventory['empty_count'] }} produk habis (0 unit)</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="inv-summary-card shadow-sm" data-bs-toggle="modal" data-bs-target="#inventoryAnalyticsModal">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="small text-muted fw-semibold text-uppercase">Barang Masuk</div>
                        <div class="fs-3 fw-bold text-primary">{{ number_format($inventory['total_stock_in'], 0, ',', '.') }}</div>
                    </div>
                    <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill p-2"><i class="bi bi-box-arrow-in-down fs-5"></i></span>
                </div>
                <div class="small text-muted mt-1">Tersedia saat ini: <strong>{{ number_format($inventory['total_stock'], 0, ',', '.') }} pcs</strong></div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="inv-summary-card shadow-sm" onclick="filterByMovement('fast')">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="small text-muted fw-semibold text-uppercase">Barang Laku / Terjual</div>
                        <div class="fs-3 fw-bold text-success">{{ number_format($inventory['total_sold'], 0, ',', '.') }}</div>
                    </div>
                    <span class="badge bg-success bg-opacity-10 text-success rounded-pill p-2"><i class="bi bi-graph-up-arrow fs-5"></i></span>
                </div>
                <div class="small text-muted mt-1">
                    <span class="text-success fw-bold">{{ $inventory['fast_count'] }} Fast</span> ·
                    <span class="text-warning fw-bold">{{ $inventory['medium_count'] }} Med</span> ·
                    <span>{{ $inventory['slow_count'] }} Slow</span>
                </div>
            </div>
        </div>
    </div>

    {{-- SEARCH BAR REAL-TIME & FILTER LENGKAP --}}
    <div class="card border-0 shadow-sm p-3 mb-4" style="border-radius: 12px;">
        <div class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small fw-bold text-muted mb-1">Cari Produk (Real-Time)</label>
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-search text-danger"></i></span>
                    <input type="text" id="productLiveSearch" class="form-control" placeholder="Nama part, SKU, kategori, status stok..." value="{{ request('search') }}" autocomplete="off">
                    <button type="button" id="clearProductSearch" class="btn btn-outline-secondary d-none" title="Hapus pencarian"><i class="bi bi-x-lg"></i></button>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label small fw-bold text-muted mb-1">Kategori</label>
                <select id="filterCategory" class="form-select">
                    <option value="all">Semua Kategori</option>
                    @foreach($allCategories as $cat)
                        <option value="{{ strtolower($cat) }}" {{ request('category') === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-bold text-muted mb-1">Status Stok</label>
                <select id="filterStockStatus" class="form-select">
                    <option value="all">Semua Stok</option>
                    <option value="low" {{ request('stock_status') === 'low' ? 'selected' : '' }}>Stok Menipis (&lt; 5)</option>
                    <option value="empty" {{ request('stock_status') === 'empty' ? 'selected' : '' }}>Habis (0)</option>
                    <option value="safe" {{ request('stock_status') === 'safe' ? 'selected' : '' }}>Stok Aman (&ge; 5)</option>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-bold text-muted mb-1">Pergerakan</label>
                <select id="filterMovement" class="form-select">
                    <option value="all">Semua Status</option>
                    <option value="fast" {{ request('movement') === 'fast' ? 'selected' : '' }}>Fast Moving</option>
                    <option value="medium" {{ request('movement') === 'medium' ? 'selected' : '' }}>Medium Moving</option>
                    <option value="slow" {{ request('movement') === 'slow' ? 'selected' : '' }}>Slow Moving</option>
                </select>
            </div>
            <div class="col-6 col-md-1">
                <button type="button" onclick="resetProductFilters()" class="btn btn-outline-secondary w-100" title="Reset Filter">
                    <i class="bi bi-arrow-counterclockwise"></i>
                </button>
            </div>
        </div>
        <div class="small text-muted mt-2">
            Menampilkan <strong id="visibleProductCount">{{ $products->count() }}</strong> produk pada halaman ini (total <strong>{{ $products->total() }}</strong> produk).
        </div>
    </div>

    {{-- TABEL PRODUK --}}
    <div class="card border-0 shadow-sm p-3" style="border-radius: 12px;">
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0" id="adminProductsTable">
                <thead class="table-light">
                    <tr>
                        <th style="width: 72px;">Gambar</th>
                        <th>Nama Produk &amp; Kategori</th>
                        <th>Kode Part / SKU</th>
                        <th class="text-end">Harga</th>
                        <th class="text-center">Stok / Masuk / Laku</th>
                        <th class="text-center">Status Pergerakan</th>
                        <th style="width: 130px;" class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($products as $p)
                    <tr class="product-row"
                        data-search="{{ strtolower($p->name . ' ' . $p->part_number . ' ' . $p->category . ' ' . ($p->motor_models ?? '') . ' ' . $p->stock_label . ' ' . $p->movement_label) }}"
                        data-category="{{ strtolower($p->category) }}"
                        data-stock="{{ $p->stock_state }}"
                        data-movement="{{ $p->movement_key }}">
                        <td class="text-center">
                            <img src="{{ $p->image_url }}" alt="{{ $p->name }}" style="width: 56px; height: 56px; object-fit: contain;" class="border rounded bg-white p-1">
                        </td>
                        <td>
                            <strong>{{ $p->name }}</strong>
                            @if($p->is_popular)
                                <span class="badge bg-warning text-dark ms-1" style="font-size: 0.65rem;">POPULER</span>
                            @endif
                            <div class="small text-muted">{{ $p->category }} @if($p->motor_models) &bull; {{ $p->motor_models }} @endif</div>
                        </td>
                        <td><span class="font-monospace small fw-semibold">{{ $p->part_number }}</span></td>
                        <td class="text-end fw-semibold">Rp {{ number_format($p->price, 0, ',', '.') }}</td>
                        <td class="text-center">
                            <div class="fw-bold {{ $p->stock_state === 'low' || $p->stock_state === 'empty' ? 'text-danger' : 'text-dark' }}">
                                {{ $p->stock }} pcs
                            </div>
                            <span class="badge {{ $p->stock_badge }} mt-1" style="font-size: 0.68rem;">
                                @if($p->stock_state === 'low') <span class="blink-dot bg-white me-1" style="width:6px;height:6px;"></span> @endif
                                {{ $p->stock_label }}
                            </span>
                            <div class="text-muted mt-1" style="font-size: 0.72rem;">
                                Masuk: <strong>{{ $p->stock_in_total }}</strong> &bull; Laku: <strong class="text-success">{{ $p->sold_count }}</strong>
                            </div>
                        </td>
                        <td class="text-center">
                            <span class="badge {{ $p->movement_badge }} px-2 py-1">
                                {{ $p->movement_label }}
                            </span>
                        </td>
                        <td class="text-center">
                            <div class="d-flex justify-content-center gap-1">
                                <a href="{{ route('admin.products.edit', $p->id) }}" class="btn btn-sm btn-warning" title="Edit Produk">
                                    <i class="bi bi-pencil-square"></i>
                                </a>
                                <form action="{{ route('admin.products.destroy', $p->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Yakin hapus produk {{ addslashes($p->name) }}?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-danger" title="Hapus Produk"><i class="bi bi-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">Belum ada produk dalam katalog.</td>
                    </tr>
                    @endforelse
                    <tr id="noProductMatchRow" class="d-none">
                        <td colspan="7" class="text-center py-5 text-muted">
                            <i class="bi bi-search fs-2 d-block mb-2"></i>
                            Tidak ada produk yang cocok dengan pencarian / filter Anda.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        @if($products->hasPages())
            <div class="mt-3 d-flex justify-content-end">
                {{ $products->links('pagination::bootstrap-5') }}
            </div>
        @endif
    </div>
</div>

{{-- MODAL RINCIAN LENGKAP INVENTORI & PERGERAKAN BARANG --}}
<div class="modal fade" id="inventoryAnalyticsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header bg-dark text-white">
                <div>
                    <h5 class="modal-title fw-bold mb-0"><i class="bi bi-boxes me-2 text-warning"></i>Rincian Lengkap Inventori &amp; Pergerakan Barang</h5>
                    <small class="opacity-75">Total {{ $inventory['total_products'] }} Produk &bull; Stok Tersedia: {{ $inventory['total_stock'] }} &bull; Barang Masuk: {{ $inventory['total_stock_in'] }} &bull; Terjual: {{ $inventory['total_sold'] }}</small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-3 p-md-4">
                <div class="row g-2 mb-3">
                    <div class="col-6 col-md-3">
                        <div class="p-2 px-3 rounded-3 bg-success bg-opacity-10 border border-success-subtle small">
                            <div class="fw-bold text-success">Fast Moving (&ge; 5 terjual)</div>
                            <div class="fs-5 fw-bold text-dark">{{ $inventory['fast_count'] }} produk</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-2 px-3 rounded-3 bg-warning bg-opacity-10 border border-warning-subtle small">
                            <div class="fw-bold text-warning-emphasis">Medium Moving (1–4 terjual)</div>
                            <div class="fs-5 fw-bold text-dark">{{ $inventory['medium_count'] }} produk</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-2 px-3 rounded-3 bg-secondary bg-opacity-10 border small">
                            <div class="fw-bold text-secondary">Slow Moving (0 terjual)</div>
                            <div class="fs-5 fw-bold text-dark">{{ $inventory['slow_count'] }} produk</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-2 px-3 rounded-3 bg-danger bg-opacity-10 border border-danger-subtle small">
                            <div class="fw-bold text-danger">Stok Menipis (&lt; 5) / Habis</div>
                            <div class="fs-5 fw-bold text-danger">{{ $inventory['low_stock_count'] + $inventory['empty_count'] }} produk</div>
                        </div>
                    </div>
                </div>

                <div class="mb-3">
                    <input type="text" id="modalInventorySearch" class="form-control" placeholder="Cari produk dalam rincian inventori...">
                </div>

                <div class="table-responsive">
                    <table class="table table-sm table-bordered table-hover align-middle mb-0" id="modalInventoryTable">
                        <thead class="table-light">
                            <tr>
                                <th>Produk</th>
                                <th>SKU</th>
                                <th class="text-center">Stok Tersedia</th>
                                <th class="text-center">Barang Masuk</th>
                                <th class="text-center">Terjual / Laku</th>
                                <th class="text-center">Peringatan Stok</th>
                                <th class="text-center">Pergerakan Barang</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($allProducts->sortByDesc('sold_count') as $item)
                            <tr class="inv-modal-row" data-search="{{ strtolower($item->name . ' ' . $item->part_number . ' ' . $item->category . ' ' . $item->stock_label . ' ' . $item->movement_label) }}">
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <img src="{{ $item->image_url }}" alt="{{ $item->name }}" style="width: 36px; height: 36px; object-fit: contain;" class="border rounded bg-white p-1">
                                        <div>
                                            <div class="fw-semibold small">{{ $item->name }}</div>
                                            <div class="text-muted" style="font-size: 0.7rem;">{{ $item->category }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="font-monospace small">{{ $item->part_number }}</td>
                                <td class="text-center fw-bold {{ $item->stock < 5 ? 'text-danger' : 'text-dark' }}">{{ $item->stock }} pcs</td>
                                <td class="text-center text-primary fw-semibold">{{ $item->stock_in_total }} pcs</td>
                                <td class="text-center text-success fw-bold">{{ $item->sold_count }} pcs</td>
                                <td class="text-center">
                                    <span class="badge {{ $item->stock_badge }}">{{ $item->stock_label }}</span>
                                </td>
                                <td class="text-center">
                                    <span class="badge {{ $item->movement_badge }}">{{ $item->movement_label }}</span>
                                </td>
                                <td class="text-center">
                                    <a href="{{ route('admin.products.edit', $item->id) }}" class="btn btn-sm btn-outline-warning py-0 px-2" title="Restock / Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('productLiveSearch');
    const clearBtn = document.getElementById('clearProductSearch');
    const catSelect = document.getElementById('filterCategory');
    const stockSelect = document.getElementById('filterStockStatus');
    const moveSelect = document.getElementById('filterMovement');
    const rows = document.querySelectorAll('.product-row');
    const visibleCountEl = document.getElementById('visibleProductCount');
    const noMatchRow = document.getElementById('noProductMatchRow');

    function applyFilters() {
        const q = (searchInput.value || '').trim().toLowerCase();
        const cat = catSelect.value;
        const stk = stockSelect.value;
        const mov = moveSelect.value;

        clearBtn.classList.toggle('d-none', q === '');

        let count = 0;
        rows.forEach(row => {
            const matchText = q === '' || row.dataset.search.includes(q);
            const matchCat = cat === 'all' || row.dataset.category === cat;
            const matchStk = stk === 'all' || row.dataset.stock === stk;
            const matchMov = mov === 'all' || row.dataset.movement === mov;

            const show = matchText && matchCat && matchStk && matchMov;
            row.classList.toggle('d-none', !show);
            if (show) count++;
        });

        visibleCountEl.textContent = count;
        if (noMatchRow) {
            noMatchRow.classList.toggle('d-none', count > 0 || rows.length === 0);
        }
    }

    searchInput.addEventListener('input', applyFilters);
    catSelect.addEventListener('change', applyFilters);
    stockSelect.addEventListener('change', applyFilters);
    moveSelect.addEventListener('change', applyFilters);
    clearBtn.addEventListener('click', () => { searchInput.value = ''; applyFilters(); });

    window.filterByStock = function(state) {
        stockSelect.value = state;
        applyFilters();
    };
    window.filterByMovement = function(mov) {
        moveSelect.value = mov;
        applyFilters();
    };
    window.resetProductFilters = function() {
        searchInput.value = '';
        catSelect.value = 'all';
        stockSelect.value = 'all';
        moveSelect.value = 'all';
        applyFilters();
    };

    const modalSearch = document.getElementById('modalInventorySearch');
    if (modalSearch) {
        modalSearch.addEventListener('input', function () {
            const q = (this.value || '').trim().toLowerCase();
            document.querySelectorAll('.inv-modal-row').forEach(row => {
                row.classList.toggle('d-none', q !== '' && !row.dataset.search.includes(q));
            });
        });
    }

    @if($showAnalytics)
        const m = new bootstrap.Modal(document.getElementById('inventoryAnalyticsModal'));
        m.show();
    @endif

    applyFilters();
});
</script>
@endpush
