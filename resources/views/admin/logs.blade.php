@extends('layouts.admin')

@section('title', 'Log Aktivitas')

@push('styles')
<style>
    .admin-card { background: #fff; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); padding: 20px; }
    .table th { background: #f8f9fa; font-size: 0.82rem; color: #555; text-transform: uppercase; }
    .table td { font-size: 0.82rem; vertical-align: middle; }
</style>
@endpush

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h3 class="fw-bold mb-1">Log Aktivitas Web</h3>
            <p class="text-muted small mb-0">Mencatat seluruh pergerakan di website (Access, Security, Produk, Pembayaran, &amp; Action Log).</p>
        </div>
        <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-danger fw-bold btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Kembali ke Dashboard
        </a>
    </div>

    {{-- SEARCH BAR & FILTER LOG AKTIVITAS --}}
    <div class="admin-card mb-4">
        <form method="GET" action="{{ route('admin.logs') }}" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small fw-bold text-muted mb-1">Cari User / Admin / Deskripsi</label>
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-search text-danger"></i></span>
                    <input type="text" id="logLiveSearch" name="search" class="form-control" placeholder="Nama user, jenis aksi, IP, URL..." value="{{ request('search') }}" autocomplete="off">
                </div>
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label small fw-bold text-muted mb-1">Jenis Aksi</label>
                <select name="action" id="logActionFilter" class="form-select">
                    <option value="all" {{ request('action', 'all') === 'all' ? 'selected' : '' }}>Semua Aksi</option>
                    @foreach($actionTypes as $act)
                        <option value="{{ $act }}" {{ request('action') === $act ? 'selected' : '' }}>{{ $act }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label small fw-bold text-muted mb-1">Tanggal</label>
                <input type="date" name="date" id="logDateFilter" class="form-control" value="{{ request('date') }}">
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-danger fw-bold w-100">
                    <i class="bi bi-funnel me-1"></i>Filter
                </button>
                @if(request()->hasAny(['search', 'action', 'date']))
                    <a href="{{ route('admin.logs') }}" class="btn btn-outline-secondary" title="Reset Filter">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                @endif
            </div>
        </form>
        <div class="small text-muted mt-2">
            Menampilkan <strong id="visibleLogCount">{{ $logs->count() }}</strong> entri log (maks. 200 terbaru).
        </div>
    </div>

    <div class="admin-card">
        <div class="table-responsive">
            <table class="table table-hover table-bordered mb-0" id="adminLogsTable">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>User / Admin</th>
                        <th>Aksi</th>
                        <th>Deskripsi</th>
                        <th>IP Address</th>
                        <th>Browser (User Agent)</th>
                        <th>URL</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                    <tr class="log-row"
                        data-search="{{ strtolower(($log->user->name ?? 'guest') . ' ' . ($log->user->email ?? '') . ' ' . $log->action . ' ' . $log->description . ' ' . ($log->ip_address ?? '') . ' ' . ($log->url ?? '') . ' ' . $log->created_at->format('Y-m-d d/m/y')) }}"
                        data-action="{{ $log->action }}"
                        data-date="{{ $log->created_at->format('Y-m-d') }}">
                        <td style="white-space: nowrap;">
                            <div>{{ $log->created_at->format('d/m/Y H:i:s') }}</div>
                        </td>
                        <td>
                            @if($log->user)
                                <span class="badge {{ $log->user->role === 'admin' ? 'bg-danger' : 'bg-primary' }}">
                                    {{ $log->user->name }}
                                </span>
                                <div class="text-muted" style="font-size: 0.68rem;">{{ ucfirst($log->user->role) }}</div>
                            @else
                                <span class="badge bg-secondary">Guest</span>
                            @endif
                        </td>
                        <td>
                            @php
                                $actionBadge = match ($log->action) {
                                    'LOGIN_SUCCESS'          => 'bg-success',
                                    'LOGIN_FAILED'           => 'bg-danger',
                                    'LOGOUT'                 => 'bg-dark',
                                    'CHECKOUT'               => 'bg-warning text-dark',
                                    'PAYMENT_PROOF_UPLOADED' => 'bg-info text-dark',
                                    'ADMIN_UPDATE'           => 'bg-primary',
                                    'PRODUCT_CREATE', 'PRODUCT_UPDATE', 'PRODUCT_DELETE' => 'bg-danger bg-opacity-75',
                                    'PROFILE_UPDATE', 'PASSWORD_CHANGE' => 'bg-success bg-opacity-75',
                                    default                  => 'bg-light text-dark border',
                                };
                            @endphp
                            <span class="badge {{ $actionBadge }}">{{ $log->action }}</span>
                        </td>
                        <td>{{ $log->description }}</td>
                        <td class="font-monospace small">{{ $log->ip_address ?? '-' }}</td>
                        <td style="max-width: 180px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="{{ $log->user_agent }}">
                            {{ $log->user_agent ?? '-' }}
                        </td>
                        <td style="max-width: 160px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="{{ $log->url }}">
                            {{ $log->url ?? '-' }}
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">Belum ada log aktivitas yang cocok.</td>
                    </tr>
                    @endforelse
                    <tr id="noLogMatchRow" class="d-none">
                        <td colspan="7" class="text-center text-muted py-4">Tidak ada log aktivitas yang sesuai pencarian.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const search = document.getElementById('logLiveSearch');
    const actionSel = document.getElementById('logActionFilter');
    const dateInput = document.getElementById('logDateFilter');
    const rows = document.querySelectorAll('.log-row');
    const countEl = document.getElementById('visibleLogCount');
    const emptyRow = document.getElementById('noLogMatchRow');

    function filterLogs() {
        const q = (search.value || '').trim().toLowerCase();
        const act = actionSel.value;
        const dt = dateInput.value;
        let visible = 0;

        rows.forEach(r => {
            const ok = (q === '' || r.dataset.search.includes(q))
                && (act === 'all' || r.dataset.action === act)
                && (dt === '' || r.dataset.date === dt);
            r.classList.toggle('d-none', !ok);
            if (ok) visible++;
        });
        countEl.textContent = visible;
        if (emptyRow) emptyRow.classList.toggle('d-none', visible > 0 || rows.length === 0);
    }

    search.addEventListener('input', filterLogs);
    actionSel.addEventListener('change', filterLogs);
    dateInput.addEventListener('change', filterLogs);
});
</script>
@endpush
