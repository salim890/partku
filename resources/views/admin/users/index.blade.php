@extends('layouts.admin')

@section('title', 'Kelola User Dan Customer')

@push('styles')
<style>
    .stat-mini-card {
        background: #fff;
        border-radius: 10px;
        padding: 20px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        border: 1px solid #eef0f2;
        display: flex;
        align-items: center;
        gap: 16px;
    }
    .stat-mini-icon {
        width: 52px;
        height: 52px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
    }
    .table th { background: #f8f9fa; font-size: 0.85rem; color: #555; text-transform: uppercase; letter-spacing: 0.5px; }
    .table td { font-size: 0.88rem; vertical-align: middle; }
</style>
@endpush

@section('content')
<div class="container-fluid px-0">

    {{-- STATS CARDS --}}
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="stat-mini-card">
                <div class="stat-mini-icon bg-primary bg-opacity-10 text-primary">
                    <i class="bi bi-people-fill"></i>
                </div>
                <div>
                    <div class="text-muted small fw-semibold">Total Pengguna</div>
                    <h3 class="fw-bold mb-0">{{ $stats['total'] }}</h3>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="stat-mini-card">
                <div class="stat-mini-icon bg-danger bg-opacity-10 text-danger">
                    <i class="bi bi-shield-lock-fill"></i>
                </div>
                <div>
                    <div class="text-muted small fw-semibold">Administrator</div>
                    <h3 class="fw-bold mb-0 text-danger">{{ $stats['admins'] }}</h3>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="stat-mini-card">
                <div class="stat-mini-icon bg-success bg-opacity-10 text-success">
                    <i class="bi bi-person-check-fill"></i>
                </div>
                <div>
                    <div class="text-muted small fw-semibold">Customer Terdaftar</div>
                    <h3 class="fw-bold mb-0 text-success">{{ $stats['customers'] }}</h3>
                </div>
            </div>
        </div>
    </div>

    {{-- FILTER & SEARCH --}}
    <div class="card border-0 shadow-sm p-4 mb-4" style="border-radius: 10px;">
        <form action="{{ route('admin.users.index') }}" method="GET" class="row g-3 align-items-end">
            <div class="col-md-6">
                <label class="form-label small fw-bold text-muted">Cari Nama / Email</label>
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Ketik nama atau alamat email..." value="{{ request('search') }}">
                </div>
            </div>

            <div class="col-md-4">
                <label class="form-label small fw-bold text-muted">Filter Role</label>
                <select name="role" class="form-select">
                    <option value="all" {{ request('role') == 'all' ? 'selected' : '' }}>Semua Role</option>
                    <option value="admin" {{ request('role') == 'admin' ? 'selected' : '' }}>Administrator</option>
                    <option value="customer" {{ request('role') == 'customer' ? 'selected' : '' }}>Customer</option>
                </select>
            </div>

            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-danger w-100 fw-bold">
                    <i class="bi bi-funnel"></i> Filter
                </button>
                @if(request()->hasAny(['search', 'role']) && (request('search') || request('role') !== 'all'))
                    <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary" title="Reset">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- TABEL USER --}}
    <div class="card border-0 shadow-sm p-4" style="border-radius: 10px;">
        <div class="table-responsive">
            <table class="table table-hover border align-middle mb-0">
                <thead>
                    <tr>
                        <th>Pengguna</th>
                        <th>Alamat Email</th>
                        <th>Role Akses</th>
                        <th>Status Email</th>
                        <th>Tanggal Terdaftar</th>
                        <th width="100" class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $u)
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="bg-dark text-white rounded-circle d-flex align-items-center justify-content-center fw-bold" style="width: 38px; height: 38px; font-size: 0.95rem;">
                                    {{ strtoupper(substr($u->name, 0, 1)) }}
                                </div>
                                <div>
                                    <div class="fw-bold text-dark">{{ $u->name }}</div>
                                    @if($u->id === auth()->id())
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size: 0.72rem;">Akun Anda</span>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td>{{ $u->email }}</td>
                        <td>
                            @if($u->role === 'admin')
                                <span class="badge bg-danger px-3 py-2"><i class="bi bi-shield-lock me-1"></i>Admin</span>
                            @else
                                <span class="badge bg-secondary px-3 py-2"><i class="bi bi-person me-1"></i>Customer</span>
                            @endif
                        </td>
                        <td>
                            @if($u->email_verified_at)
                                <span class="badge bg-success bg-opacity-10 text-success border border-success-subtle">
                                    <i class="bi bi-check-circle-fill me-1"></i>Terverifikasi
                                </span>
                            @else
                                <span class="badge bg-warning bg-opacity-10 text-warning border border-warning-subtle">
                                    <i class="bi bi-clock-history me-1"></i>Belum Verifikasi
                                </span>
                            @endif
                        </td>
                        <td>
                            <div>{{ $u->created_at->format('d M Y') }}</div>
                            <small class="text-muted">{{ $u->created_at->format('H:i') }} WIB</small>
                        </td>
                        <td class="text-center">
                            @if($u->id !== auth()->id())
                                <form action="{{ route('admin.user.delete', $u->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus akun {{ $u->name }} ({{ $u->email }})?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus Pengguna">
                                        <i class="bi bi-trash"></i> Hapus
                                    </button>
                                </form>
                            @else
                                <span class="text-muted small">Aktif</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-5">
                            <i class="bi bi-person-x fs-1 d-block mb-2 text-secondary"></i>
                            Tidak ada data pengguna ditemukan.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- PAGINATION --}}
        @if($users->hasPages())
            <div class="mt-4 d-flex justify-content-end">
                {{ $users->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
