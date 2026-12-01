<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#4A3B32">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Admin Dashboard — bikinsurat')</title>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'%3E%3Crect width='24' height='24' rx='6' fill='%234A3B32'/%3E%3Crect x='4' y='6.5' width='16' height='11' rx='2.5' stroke='%23C5A880' stroke-width='1.6' fill='none'/%3E%3Cpath d='m4.5 8 7.5 4.5L19.5 8' stroke='%23C5A880' stroke-width='1.6' fill='none' stroke-linecap='round'/%3E%3C/svg%3E">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,500;0,600;0,700;0,800;1,500;1,600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/bikinsurat.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
    @stack('styles')
</head>
<body class="admin-body">
    <div class="admin-shell">
        <aside class="admin-sidebar" id="adminSidebar">
            <a href="{{ url('/') }}" class="brand" aria-label="bikinsurat — kembali ke situs">
                <span class="brand-icon">
                    <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="3"/><path d="m2 7 10 6 10-6"/></svg>
                </span>
                <span class="brand-text">bikin<span>surat</span></span>
            </a>

            <p class="admin-nav-label">Manajemen</p>
            <nav class="admin-nav" aria-label="Menu dashboard admin">
                <button type="button" class="active" data-tab="templates" data-title="Template Editor" data-subtitle="Kelola template surat yang tersedia">
                    <span class="nav-icon">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v5h6"/><path d="M9 13h6"/><path d="M9 17h6"/></svg>
                    </span>
                    <span class="nav-text">
                        Template Editor
                        <small>Tabel manajemen surat</small>
                    </span>
                </button>
                <button type="button" data-tab="trending" data-title="Trending Controller" data-subtitle="Atur surat yang tampil di posisi populer">
                    <span class="nav-icon">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m3 17 6-6 4 4 8-8"/><path d="M15 7h6v6"/></svg>
                    </span>
                    <span class="nav-text">
                        Trending Controller
                        <small>Kontrol konten populer</small>
                    </span>
                </button>
                <button type="button" data-tab="testimonials" data-title="Moderasi Testimoni" data-subtitle="Setujui atau sembunyikan ulasan pengguna">
                    <span class="nav-icon">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 2 3.1 6.3 6.9 1-5 4.9 1.2 6.8-6.2-3.2L5.8 21 7 14.2l-5-4.9 6.9-1L12 2z"/></svg>
                    </span>
                    <span class="nav-text">
                        Moderasi Testimoni
                        <small>{{ $pendingTestimonials ?? 0 }} menunggu tinjauan</small>
                    </span>
                </button>
                <button type="button" data-tab="monitoring" data-title="System Error Monitoring" data-subtitle="Pantau log error dan kesehatan sistem">
                    <span class="nav-icon">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12h4l3 8 4-16 3 8h4"/></svg>
                    </span>
                    <span class="nav-text">
                        System Error Monitoring
                        <small>Log error &amp; health check</small>
                    </span>
                </button>
            </nav>

            <div class="admin-sidebar-foot">
                <div class="admin-user">
                    <span class="avatar">{{ strtoupper(substr($adminUsername ?? 'admin', 0, 2)) }}</span>
                    <span class="admin-user-info">
                        <strong>{{ $adminUsername ?? 'admin' }}</strong>
                        <span>Administrator</span>
                    </span>
                </div>
                <form method="POST" action="{{ route('secret.admin.logout') }}">
                    @csrf
                    <button type="submit" class="admin-logout">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/></svg>
                        Keluar
                    </button>
                </form>
            </div>
        </aside>

        <div class="admin-main">
            <header class="admin-topbar">
                <div class="admin-topbar-left">
                    <button type="button" class="admin-menu-toggle" id="adminMenuToggle" aria-label="Buka menu admin" aria-expanded="false" aria-controls="adminSidebar">
                        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 6h16"/><path d="M4 12h16"/><path d="M4 18h16"/></svg>
                    </button>
                    <div>
                        <div class="admin-topbar-title" id="adminPageTitle">@yield('admin_title', 'Template Editor')</div>
                        <div class="admin-topbar-sub" id="adminPageSubtitle">@yield('admin_subtitle', 'Kelola template surat yang tersedia')</div>
                    </div>
                </div>
                <div class="admin-topbar-actions">
                    <a href="{{ url('/') }}" class="btn btn-ghost btn-sm">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                        <span>Lihat Situs</span>
                    </a>
                    <span class="badge badge-gold">Admin</span>
                </div>
            </header>

            <main class="admin-content">
                @yield('content')
            </main>
        </div>
    </div>

    <div class="admin-overlay" id="adminOverlay"></div>
    <div class="toast-stack" id="toastStack" aria-live="polite" aria-atomic="false"></div>

    <script src="{{ asset('js/bikinsurat.js') }}"></script>
    <script src="{{ asset('js/admin.js') }}"></script>
    @stack('scripts')
</body>
</html>
