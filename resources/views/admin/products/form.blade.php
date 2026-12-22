@extends('layouts.admin')
@section('title', isset($product) && $product ? 'Edit Produk' : 'Tambah Produk Baru')

@section('content')
@php
    $isEdit = isset($product) && $product && $product->exists;
@endphp
<div class="container-fluid px-0">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm p-4" style="border-radius: 12px;">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4 pb-3 border-bottom">
                    <div>
                        <h4 class="fw-bold mb-1">
                            @if($isEdit)
                                <i class="bi bi-pencil-square text-warning me-2"></i>Edit Produk #{{ $product->id }}
                            @else
                                <i class="bi bi-plus-circle-fill text-danger me-2"></i>Tambah Produk Baru
                            @endif
                        </h4>
                        <small class="text-muted">
                            @if($isEdit)
                                Mengubah data produk <strong>{{ $product->name }}</strong> (SKU: {{ $product->part_number }})
                            @else
                                Tambahkan suku cadang baru ke katalog PartKu (tersimpan permanen ke PostgreSQL &amp; public/uploads/products)
                            @endif
                        </small>
                    </div>
                    <a href="{{ route('admin.products.index') }}" class="btn btn-outline-secondary btn-sm fw-bold">
                        <i class="bi bi-arrow-left me-1"></i>Kembali
                    </a>
                </div>

                <form action="{{ $isEdit ? route('admin.products.update', $product->id) : route('admin.products.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @if($isEdit)
                        @method('PUT')
                    @endif

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">Nama Produk <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $isEdit ? $product->name : '') }}" placeholder="Contoh: V-Belt Vario 150 K59" required>
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">Kode Part / SKU (Unik) <span class="text-danger">*</span></label>
                            <input type="text" name="part_number" class="form-control font-monospace @error('part_number') is-invalid @enderror" value="{{ old('part_number', $isEdit ? $product->part_number : '') }}" placeholder="Contoh: 23100-K59-A11" required>
                            @error('part_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <div class="row g-3 mt-1">
                        <div class="col-md-4">
                            <label class="form-label fw-bold small">Kategori <span class="text-danger">*</span></label>
                            @php $selectedCat = old('category', $isEdit ? $product->category : 'Mesin'); @endphp
                            <select name="category" class="form-select @error('category') is-invalid @enderror" required>
                                <option value="Mesin" {{ $selectedCat == 'Mesin' ? 'selected' : '' }}>Mesin</option>
                                <option value="CVT" {{ $selectedCat == 'CVT' ? 'selected' : '' }}>CVT</option>
                                <option value="Pengereman" {{ $selectedCat == 'Pengereman' ? 'selected' : '' }}>Pengereman</option>
                                <option value="Kelistrikan" {{ $selectedCat == 'Kelistrikan' ? 'selected' : '' }}>Kelistrikan</option>
                                <option value="Body" {{ $selectedCat == 'Body' ? 'selected' : '' }}>Body</option>
                                <option value="Aksesoris" {{ $selectedCat == 'Aksesoris' ? 'selected' : '' }}>Aksesoris</option>
                            </select>
                            @error('category')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold small">Harga Jual (Rp) <span class="text-danger">*</span></label>
                            <input type="number" name="price" min="0" class="form-control @error('price') is-invalid @enderror" value="{{ old('price', $isEdit ? $product->price : '') }}" placeholder="Contoh: 125000" required>
                            @error('price')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold small">Stok Saat Ini <span class="text-danger">*</span></label>
                            <input type="number" name="stock" min="0" class="form-control @error('stock') is-invalid @enderror" value="{{ old('stock', $isEdit ? $product->stock : 0) }}" required>
                            @error('stock')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    @if($isEdit)
                        <div class="mt-3 p-3 rounded-3 bg-light border">
                            <div class="row align-items-center g-2">
                                <div class="col-md-6">
                                    <label class="form-label fw-bold small mb-1 text-success">
                                        <i class="bi bi-box-arrow-in-down me-1"></i>Tambah Barang Masuk (+ Restock)
                                    </label>
                                    <input type="number" name="add_stock" min="0" class="form-control form-control-sm" value="{{ old('add_stock', 0) }}" placeholder="0">
                                </div>
                                <div class="col-md-6 small text-muted">
                                    Isi jumlah stok baru yang datang dari supplier. Sistem otomatis menambahkan ke <strong>Stok Tersedia</strong> dan mencatatnya di analitik <strong>Jumlah Barang Masuk</strong> (saat ini: <strong>{{ $product->stock_in ?? $product->stock }} pcs</strong>).
                                </div>
                            </div>
                        </div>
                    @endif

                    <div class="mt-3">
                        <label class="form-label fw-bold small">Kompatibel Motor (Pisahkan dengan koma)</label>
                        <input type="text" name="motor_models" class="form-control" placeholder="Contoh: Beat, Vario, Scoopy, PCX" value="{{ old('motor_models', $isEdit ? $product->motor_models : '') }}">
                    </div>

                    <div class="mt-3">
                        <label class="form-label fw-bold small">Deskripsi Produk</label>
                        <textarea name="description" class="form-control" rows="3" placeholder="Jelaskan spesifikasi, fungsi, dan keunggulan suku cadang...">{{ old('description', $isEdit ? $product->description : '') }}</textarea>
                    </div>

                    <div class="mt-3">
                        <label class="form-label fw-bold small">Gambar Produk</label>
                        <div class="row g-3 align-items-center">
                            <div class="col-auto">
                                <img id="productImagePreview"
                                     src="{{ $isEdit ? $product->image_url : 'https://api.iconify.design/mdi:cog.svg?color=%23666666&width=120&height=120' }}"
                                     alt="Preview"
                                     class="border rounded-3 bg-white p-1"
                                     style="width: 96px; height: 96px; object-fit: contain;">
                            </div>
                            <div class="col">
                                <input type="file" name="image" id="productImageInput" class="form-control @error('image') is-invalid @enderror" accept="image/jpeg,image/png,image/webp">
                                @error('image')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                <small class="text-muted d-block mt-1">Format: JPG, PNG, WEBP (Maks. 3MB). Disimpan ke <code>public/uploads/products/</code> + backup Base64 Data URI agar tidak hilang di Wasmer Edge.</small>
                            </div>
                        </div>
                    </div>

                    <div class="form-check my-4">
                        <input class="form-check-input" type="checkbox" name="is_popular" value="1" id="is_popular" {{ old('is_popular', $isEdit ? $product->is_popular : false) ? 'checked' : '' }}>
                        <label class="form-check-label fw-bold small" for="is_popular">Tampilkan di Halaman Home (Produk Populer)</label>
                    </div>

                    <div class="d-flex flex-column flex-sm-row gap-2">
                        <button type="submit" class="btn {{ $isEdit ? 'btn-warning text-dark' : 'btn-danger' }} flex-fill fw-bold py-2">
                            <i class="bi {{ $isEdit ? 'bi-save' : 'bi-plus-lg' }} me-1"></i>
                            {{ $isEdit ? 'Simpan Perubahan Produk' : 'Tambah Produk ke Katalog' }}
                        </button>
                        <a href="{{ route('admin.products.index') }}" class="btn btn-light border px-4 py-2">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const input = document.getElementById('productImageInput');
    const preview = document.getElementById('productImagePreview');
    if (input && preview) {
        input.addEventListener('change', function() {
            const file = this.files && this.files[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = e => { preview.src = e.target.result; };
            reader.readAsDataURL(file);
        });
    }
});
</script>
@endpush
