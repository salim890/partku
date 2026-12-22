<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Admin PartKu - @yield('title')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        html, body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            background-color: #f4f4f4;
            overflow-x: clip;
            max-width: 100%;
        }

        /* Desktop Sidebar */
        .sidebar {
            width: 260px;
            height: 100vh;
            position: fixed;
            left: 0;
            top: 0;
            background: #141720;
            color: white;
            padding-top: 20px;
            z-index: 1050;
            transition: width 0.3s cubic-bezier(0.4, 0, 0.2, 1), transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            overflow-x: hidden;
            overflow-y: auto;
            white-space: nowrap;
        }
        .sidebar.collapsed {
            width: 75px;
        }

        .sidebar-brand {
            font-size: 1.4rem;
            font-weight: 800;
            text-align: center;
            margin-bottom: 22px;
            color: white;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 0 14px;
            overflow: hidden;
        }
        .sidebar.collapsed .sidebar-brand span.brand-text {
            display: none;
        }
        .sidebar-brand span.brand-name {
            color: #ff3c00;
        }

        .sidebar-menu {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        .sidebar-menu li a,
        .sidebar-menu li button {
            color: #aaa;
            text-decoration: none;
            display: flex;
            align-items: center;
            padding: 13px 20px;
            font-weight: 500;
            transition: all 0.2s;
            border-left: 3px solid transparent;
            width: 100%;
            background: none;
            border-top: none;
            border-right: none;
            border-bottom: none;
            cursor: pointer;
            text-align: left;
        }
        .sidebar-menu li a:hover,
        .sidebar-menu li a.active,
        .sidebar-menu li button:hover {
            background: #232735;
            color: white;
            border-left-color: #ff3c00;
        }
        .sidebar-menu li a i,
        .sidebar-menu li button i {
            font-size: 1.2rem;
            min-width: 28px;
            text-align: center;
            margin-right: 12px;
            transition: margin 0.3s;
        }

        @media (min-width: 992px) {
            .sidebar.collapsed .sidebar-menu li a,
            .sidebar.collapsed .sidebar-menu li button {
                padding: 13px 0;
                justify-content: center;
            }
            .sidebar.collapsed .sidebar-menu li a i,
            .sidebar.collapsed .sidebar-menu li button i {
                margin-right: 0;
            }
            .sidebar.collapsed .sidebar-menu li a span.menu-text,
            .sidebar.collapsed .sidebar-menu li button span.menu-text {
                display: none;
            }
        }

        /* Main Content */
        .main-content {
            margin-left: 260px;
            padding: 24px 28px;
            min-height: 100vh;
            transition: margin-left 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            max-width: 100%;
            overflow-x: clip;
        }
        .main-content.expanded {
            margin-left: 75px;
        }

        .topbar {
            background: white;
            padding: 14px 20px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            margin-bottom: 22px;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
        }
        .btn-sidebar-toggle {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            color: #333;
            width: 38px;
            height: 38px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            flex-shrink: 0;
            transition: all 0.2s;
        }
        .btn-sidebar-toggle:hover {
            background: #e9ecef;
            color: #000;
        }

        .table-responsive {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            max-width: 100%;
        }

        /* Mobile & Tablet Collapsible Drawer (< 992px) */
        .admin-sidebar-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(15, 17, 25, 0.55);
            backdrop-filter: blur(4px);
            z-index: 1045;
        }
        .admin-sidebar-backdrop.is-open {
            display: block;
        }

        @media (max-width: 991.98px) {
            .sidebar {
                width: 268px !important;
                transform: translateX(-100%);
                box-shadow: 10px 0 30px rgba(0, 0, 0, 0.35);
            }
            .sidebar.mobile-open {
                transform: translateX(0);
            }
            .main-content,
            .main-content.expanded {
                margin-left: 0 !important;
                padding: 14px;
                width: 100%;
            }
            .topbar {
                padding: 12px 14px;
            }
            .topbar h5 {
                font-size: 1rem;
            }
        }
    </style>
    @stack('styles')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

    <div class="admin-sidebar-backdrop" id="adminSidebarBackdrop"></div>

    {{-- SIDEBAR ADMIN --}}
    <div class="sidebar" id="adminSidebar">
        <div class="d-flex align-items-center justify-content-between px-3 mb-3">
            <a href="{{ route('admin.dashboard') }}" class="sidebar-brand mb-0 px-0" title="PartKu Admin Panel">
                <i class="bi bi-shield-lock-fill text-danger fs-3"></i>
                <span class="brand-text">Admin<span class="brand-name">Ku</span></span>
            </a>
            <button type="button" class="btn btn-sm text-white d-lg-none border-0 fs-5" id="mobileSidebarClose" aria-label="Tutup Menu">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        <ul class="sidebar-menu">
            <li>
                <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" title="Dashboard">
                    <i class="bi bi-grid-1x2-fill"></i>
                    <span class="menu-text">Dashboard</span>
                </a>
            </li>
            <li>
                <a href="{{ route('admin.products.index') }}" class="{{ request()->routeIs('admin.products.*') ? 'active' : '' }}" title="Katalog Produk">
                    <i class="bi bi-box-seam-fill"></i>
                    <span class="menu-text">Katalog Produk</span>
                </a>
            </li>
            <li>
                <a href="{{ route('admin.orders.index') }}" class="{{ request()->routeIs('admin.orders.*') ? 'active' : '' }}" title="Penjualan / Transaksi">
                    <i class="bi bi-receipt"></i>
                    <span class="menu-text">Penjualan / Transaksi</span>
                </a>
            </li>
            <li>
                <a href="{{ route('admin.users.index') }}" class="{{ request()->routeIs('admin.users.*') ? 'active' : '' }}" title="Kelola User & Customer">
                    <i class="bi bi-people-fill"></i>
                    <span class="menu-text">Kelola User &amp; Customer</span>
                </a>
            </li>
            <li>
                <a href="{{ route('admin.chat.index') }}" class="{{ request()->routeIs('admin.chat.*') ? 'active' : '' }}" title="Live Support Chat">
                    <i class="bi bi-chat-dots-fill"></i>
                    <span class="menu-text d-flex align-items-center justify-content-between flex-grow-1">
                        <span>Live Super Chat</span>
                        @php
                            $__adminUnreadChats = \App\Models\ChatMessage::whereHas('sender', fn($q) => $q->where('role', '!=', 'admin'))->where('is_read', false)->count();
                        @endphp
                        <span class="badge bg-danger rounded-pill ms-2 {{ $__adminUnreadChats > 0 ? '' : 'd-none' }}" id="sidebarChatUnreadBadge">{{ $__adminUnreadChats }}</span>
                    </span>
                </a>
            </li>
            <li>
                <a href="{{ route('admin.logs') }}" class="{{ request()->routeIs('admin.logs') ? 'active' : '' }}" title="Log Aktivitas">
                    <i class="bi bi-list-check"></i>
                    <span class="menu-text">Log Aktivitas</span>
                </a>
            </li>
            <li>
                <a href="{{ route('profile.edit') }}" class="{{ request()->routeIs('profile.*') ? 'active' : '' }}" title="Profil & Keamanan Akun">
                    <i class="bi bi-person-gear"></i>
                    <span class="menu-text">Profil &amp; Keamanan</span>
                </a>
            </li>

            <li><hr class="border-secondary mx-3 my-2"></li>

            <li>
                <a href="{{ route('home') }}" title="Ke Halaman Toko">
                    <i class="bi bi-house-door-fill"></i>
                    <span class="menu-text">Ke Halaman Toko</span>
                </a>
            </li>
            <li>
                <form action="{{ route('logout') }}" method="POST" class="js-admin-logout-form">
                    @csrf
                    <button type="submit" title="Logout">
                        <i class="bi bi-box-arrow-right"></i>
                        <span class="menu-text">Logout</span>
                    </button>
                </form>
            </li>
        </ul>
    </div>

    {{-- MAIN CONTENT ADMIN --}}
    <div class="main-content" id="adminMainContent">
        <div class="topbar">
            <div class="d-flex align-items-center gap-2 gap-sm-3">
                <button type="button" class="btn-sidebar-toggle" id="sidebarToggle" title="Buka/Tutup Sidebar" aria-label="Toggle Sidebar">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <h5 class="mb-0 fw-bold text-truncate" style="max-width: 56vw;">@yield('title')</h5>
            </div>
            <div class="d-flex align-items-center gap-2 gap-sm-3 ms-auto">
                <span class="badge bg-danger">Administrator</span>
                <span class="text-muted small d-none d-sm-inline">Halo, <strong>{{ auth()->user()->name }}</strong></span>
            </div>
        </div>

        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i> {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i> {{ $errors->first() }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @yield('content')
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const sidebar = document.getElementById('adminSidebar');
            const mainContent = document.getElementById('adminMainContent');
            const toggleBtn = document.getElementById('sidebarToggle');
            const backdrop = document.getElementById('adminSidebarBackdrop');
            const mobileClose = document.getElementById('mobileSidebarClose');

            const isMobile = () => window.innerWidth < 992;

            const closeMobileDrawer = () => {
                sidebar.classList.remove('mobile-open');
                backdrop.classList.remove('is-open');
            };

            if (!isMobile() && localStorage.getItem('admin_sidebar_collapsed') === 'true') {
                sidebar.classList.add('collapsed');
                mainContent.classList.add('expanded');
            }

            if (toggleBtn) {
                toggleBtn.addEventListener('click', function() {
                    if (isMobile()) {
                        const willOpen = !sidebar.classList.contains('mobile-open');
                        sidebar.classList.toggle('mobile-open', willOpen);
                        backdrop.classList.toggle('is-open', willOpen);
                    } else {
                        sidebar.classList.toggle('collapsed');
                        mainContent.classList.toggle('expanded');
                        const isCollapsed = sidebar.classList.contains('collapsed');
                        localStorage.setItem('admin_sidebar_collapsed', isCollapsed ? 'true' : 'false');
                    }
                });
            }

            if (backdrop) backdrop.addEventListener('click', closeMobileDrawer);
            if (mobileClose) mobileClose.addEventListener('click', closeMobileDrawer);
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && isMobile()) closeMobileDrawer();
            });
            window.addEventListener('resize', function () {
                if (!isMobile()) closeMobileDrawer();
            });

            // Broadcast logout ke tab lain
            document.querySelectorAll('.js-admin-logout-form').forEach(f => {
                f.addEventListener('submit', function () {
                    try { localStorage.setItem('partku_session_event', 'logout:' + Date.now()); } catch (e) {}
                });
            });
            window.addEventListener('storage', function (e) {
                if (e.key === 'partku_session_event' && e.newValue && e.newValue.startsWith('logout:')) {
                    alert('Sesi Anda telah berakhir atau di-logout dari tab lain. Anda akan diarahkan ke halaman login.');
                    window.location.href = '{{ route('login') }}';
                }
            });

            // Live unread chat badge polling di sidebar admin
            const sidebarChatBadge = document.getElementById('sidebarChatUnreadBadge');
            function refreshAdminUnreadBadge() {
                if (!sidebarChatBadge) return;
                fetch('{{ route('admin.chat.unread') }}', { headers: { 'Accept': 'application/json' } })
                    .then(res => {
                        if (res.status === 401 || res.status === 419) {
                            window.location.href = '{{ route('login') }}';
                            return null;
                        }
                        return res.json();
                    })
                    .then(data => {
                        if (data && data.status === 'success') {
                            const c = Number(data.unread || 0);
                            sidebarChatBadge.textContent = c;
                            sidebarChatBadge.classList.toggle('d-none', c <= 0);
                        }
                    })
                    .catch(() => {});
            }
            setInterval(refreshAdminUnreadBadge, 8000);
        });
    </script>
    @stack('scripts')
</body>
</html>
