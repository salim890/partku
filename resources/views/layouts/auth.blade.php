<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#e11d48">
    <meta name="robots" content="noindex, nofollow">

    <title>@yield('title', 'Autentikasi') — PartKu Indonesia</title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🔧</text></svg>">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Syne:wght@700;800&display=swap" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        body.auth-body {
            min-height: 100vh;
            background: radial-gradient(circle at top left, rgba(225, 29, 72, 0.06), transparent 42%),
                        radial-gradient(circle at bottom right, rgba(15, 23, 42, 0.05), transparent 45%),
                        #f8fafc;
            display: flex;
            flex-direction: column;
        }
        .auth-brand-link {
            display: inline-flex;
            align-items: center;
            gap: 0.65rem;
            text-decoration: none;
            color: #0f172a;
            transition: opacity 0.2s ease, transform 0.2s ease;
        }
        .auth-brand-link:hover {
            color: #0f172a;
            opacity: 0.85;
            transform: translateY(-1px);
        }
        .auth-brand-badge {
            width: 44px;
            height: 44px;
            border-radius: 14px;
            background: #ffffff;
            border: 1px solid rgba(15, 23, 42, 0.08);
            box-shadow: 0 6px 18px rgba(15, 23, 42, 0.06);
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .auth-brand-name {
            font-family: 'Syne', 'Plus Jakarta Sans', sans-serif;
            font-weight: 800;
            font-size: 1.45rem;
            letter-spacing: -0.03em;
            line-height: 1;
        }
        .auth-card {
            width: 100%;
            max-width: 460px;
            background: #ffffff;
            border: 1px solid rgba(15, 23, 42, 0.07);
            border-radius: 1.5rem;
            box-shadow: 0 20px 50px rgba(15, 23, 42, 0.07);
        }
    </style>

    @stack('styles')
</head>
<body class="auth-body">
    <div class="partku-grain-overlay" aria-hidden="true"></div>

    <main class="flex-grow-1 d-flex flex-column justify-content-center align-items-center px-3 py-5">
        <div class="text-center mb-4">
            <a href="{{ route('home') }}" class="auth-brand-link" title="Kembali ke Beranda PartKu">
                <span class="auth-brand-badge">
                    <img src="{{ asset('images/honda-logo.png') }}" alt="PartKu Indonesia" style="height: 24px; object-fit: contain;">
                </span>
                <span class="auth-brand-name">Part<span class="text-danger">Ku</span></span>
            </a>
        </div>

        @yield('content')

        <p class="text-center text-muted mt-4 mb-0" style="font-size: 0.78rem;">
            &copy; {{ date('Y') }} PT PartKu Indonesia. Seluruh hak cipta dilindungi.
        </p>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
</body>
</html>
