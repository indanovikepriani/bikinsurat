<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#3E2723">
    <meta name="description" content="@yield('meta_description', 'BikinSurat - platform pembuatan surat resmi berbasis AI. Profesional, rapi, dan mudah digunakan.')">
    <title>@yield('title', 'BikinSurat - SuratKilat AI')</title>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'%3E%3Crect width='24' height='24' rx='6' fill='%233E2723'/%3E%3Crect x='4' y='6.5' width='16' height='11' rx='2.5' stroke='%238D5B4C' stroke-width='1.6' fill='none'/%3E%3Cpath d='m4.5 8 7.5 4.5L19.5 8' stroke='%238D5B4C' stroke-width='1.6' fill='none' stroke-linecap='round'/%3E%3C/svg%3E">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lora:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/bikinsurat.css') }}">
    @stack('styles')
</head>
<body class="@yield('body_class')">
    <a href="#konten-utama" class="skip-link">Lewati ke konten utama</a>

    @php
        $navCategories = $navCategories ?? collect();
    @endphp

    <header class="site-header">
        <nav class="navbar" aria-label="Navigasi utama">
            <div class="nav-container">
                <a href="{{ route('home') }}" class="brand" aria-label="bikinsurat â€” kembali ke halaman utama">
                    <span class="brand-icon">
                        <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="3"/><path d="m2 7 10 6 10-6"/></svg>
                    </span>
                    <span class="brand-text">bikin<span>surat</span></span>
                </a>

                <ul class="nav-menu" id="navMenu">
                    <li class="nav-item">
                        <a href="{{ route('home') }}" class="nav-link {{ request()->routeIs('home') ? 'active' : '' }}">Halaman Utama</a>
                    </li>
                    <li class="nav-item dropdown">
                        <a href="{{ route('generator') }}" class="nav-link dropdown-toggle {{ request()->routeIs('generator') ? 'active' : '' }}" aria-haspopup="true" aria-expanded="false">
                            Jenis Surat
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                        </a>
                        <ul class="dropdown-menu">
                            <li>
                                <a class="dropdown-item" href="{{ route('generator') }}">
                                    <span class="dropdown-item-icon">
                                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
                                    </span>
                                    <span>
                                        <span class="dropdown-item-title">Semua Jenis Surat</span>
                                        <span class="dropdown-item-desc">Buka generator surat</span>
                                    </span>
                                </a>
                            </li>
                            @if ($navCategories->isNotEmpty())
                                <li class="dropdown-divider" role="separator"></li>
                                @foreach ($navCategories as $category)
                                    <li>
                                        <a class="dropdown-item" href="{{ route('generator', ['kategori' => $category]) }}">
                                            <span class="dropdown-item-icon">
                                                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v5h6"/><path d="M9 13h6"/><path d="M9 17h6"/></svg>
                                            </span>
                                            <span>
                                                <span class="dropdown-item-title">{{ $category }}</span>
                                                <span class="dropdown-item-desc">Template {{ $category }}</span>
                                            </span>
                                        </a>
                                    </li>
                                @endforeach
                            @endif
                        </ul>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('history') }}" class="nav-link {{ request()->routeIs('history') ? 'active' : '' }}">Riwayat Surat</a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('home') }}#testimoni" class="nav-link">Testimoni</a>
                    </li>
                    @guest
                        <li class="nav-item">
                            <a href="{{ route('login') }}" class="nav-link">Masuk</a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('register') }}" class="nav-link">Daftar</a>
                        </li>
                    @endguest
                    @auth
                        <li class="nav-item nav-user-item">
                            <span class="nav-link nav-user-name">{{ auth()->user()->name }}</span>
                        </li>
                        @if (auth()->user()->isAdmin())
                            <li class="nav-item">
                                <a href="{{ route('secret.admin.dashboard') }}" class="nav-link">Panel Admin</a>
                            </li>
                        @endif
                        <li class="nav-item">
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="nav-link">Keluar</button>
                            </form>
                        </li>
                    @endauth
                    <li class="nav-item nav-cta-item">
                        <a href="{{ route('generator') }}" class="nav-cta">Bikin Surat</a>
                    </li>
                </ul>

                <button class="hamburger" id="navToggle" type="button" aria-label="Buka menu navigasi" aria-expanded="false" aria-controls="navMenu">
                    <span></span>
                    <span></span>
                    <span></span>
                </button>
            </div>
        </nav>
    </header>

    <main class="site-main" id="konten-utama">
        @yield('content')
    </main>

    <footer class="site-footer">
        <div class="container footer-grid">
            <div class="footer-brand">
                <a href="{{ route('home') }}" class="brand">
                    <span class="brand-icon">
                        <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="3"/><path d="m2 7 10 6 10-6"/></svg>
                    </span>
                    <span class="brand-text">bikin<span>surat</span></span>
                </a>
                <p>Platform pembuatan surat resmi berbasis AI yang cepat, rapi, dan profesional. Bisa digunakan tanpa akun; login tersedia untuk menyimpan riwayat surat.</p>
            </div>
            <div class="footer-col">
                <h4>Menu</h4>
                <ul>
                    <li><a href="{{ route('home') }}">Halaman Utama</a></li>
                    <li><a href="{{ route('generator') }}">Buat Surat</a></li>
                    <li><a href="{{ route('history') }}">Riwayat Surat</a></li>
                    <li><a href="{{ route('home') }}#testimoni">Testimoni</a></li>
                    @guest
                        <li><a href="{{ route('login') }}">Masuk</a></li>
                        <li><a href="{{ route('register') }}">Daftar</a></li>
                    @endguest
                    @auth
                        <li><a href="{{ route('history') }}">Riwayat Saya</a></li>
                    @endauth
                </ul>
            </div>
            <div class="footer-col">
                <h4>Hubungi Kami</h4>
                <ul>
                    <li>
                        <a href="mailto:halo@bikinsurat.id">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="3"/><path d="m2 7 10 6 10-6"/></svg>
                            halo@bikinsurat.id
                        </a>
                    </li>
                    <li>
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                        Indonesia
                    </li>
                    <li>
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                        Senin â€“ Jumat, 09.00 â€“ 17.00 WIB
                    </li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <div class="container">
                <span>&copy; {{ date('Y') }} bikinsurat â€” SuratKilat AI. Semua hak dilindungi.</span>
                <a href="{{ route('secret.admin.login') }}" class="footer-badge">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2.5"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
                    <span>Area Admin</span>
                </a>
            </div>
        </div>
    </footer>

    <div class="toast-stack" id="toastStack" aria-live="polite" aria-atomic="false"></div>

    <script src="{{ asset('js/bikinsurat.js') }}"></script>
    @stack('scripts')
</body>
</html>

