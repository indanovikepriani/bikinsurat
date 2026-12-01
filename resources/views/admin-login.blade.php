<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#4A3B32">
    <meta name="robots" content="noindex, nofollow">
    <title>Admin Login — bikinsurat</title>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'%3E%3Crect width='24' height='24' rx='6' fill='%234A3B32'/%3E%3Crect x='4' y='6.5' width='16' height='11' rx='2.5' stroke='%23C5A880' stroke-width='1.6' fill='none'/%3E%3Cpath d='m4.5 8 7.5 4.5L19.5 8' stroke='%23C5A880' stroke-width='1.6' fill='none' stroke-linecap='round'/%3E%3C/svg%3E">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,500;0,600;0,700;0,800;1,500;1,600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/bikinsurat.css') }}">
</head>
<body>
    <main class="auth-page">
        <aside class="auth-visual">
            <a href="{{ url('/') }}" class="brand" aria-label="bikinsurat — kembali ke halaman utama">
                <span class="brand-icon">
                    <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="3"/><path d="m2 7 10 6 10-6"/></svg>
                </span>
                <span class="brand-text">bikin<span>surat</span></span>
            </a>

            <div>
                <span class="hero-eyebrow" style="margin-bottom: 22px;">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2.5"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
                    Area Terbatas
                </span>
                <h2>Kelola Surat, <em>Jaga Kualitas</em> Layanan.</h2>
                <p>Dashboard admin bikinsurat digunakan untuk mengelola template surat, mengatur konten trending, dan memantau kesehatan sistem secara real-time.</p>
                <ul class="auth-points">
                    <li>
                        <span class="check-icon">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                        </span>
                        Template editor dengan pencarian cepat
                    </li>
                    <li>
                        <span class="check-icon">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                        </span>
                        Trending controller yang fleksibel
                    </li>
                    <li>
                        <span class="check-icon">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                        </span>
                        Monitoring error dan health check
                    </li>
                </ul>
            </div>

            <p style="font-size: .78rem; color: rgba(249,246,240,.42);">&copy; {{ date('Y') }} bikinsurat — SuratKilat AI</p>
        </aside>

        <section class="auth-card-wrap">
            <div class="auth-card">
                <div class="auth-card-head">
                    <a href="{{ url('/') }}" class="brand" aria-label="bikinsurat">
                        <span class="brand-icon" style="background: var(--gold-soft); border-color: var(--gold-border); color: var(--gold-deep);">
                            <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="3"/><path d="m2 7 10 6 10-6"/></svg>
                        </span>
                        <span class="brand-text" style="color: var(--espresso-dark);">bikin<span>surat</span></span>
                    </a>
                    <h1>Selamat Datang</h1>
                    <p>Masuk ke dashboard admin untuk melanjutkan.</p>
                </div>

                <form method="POST" action="{{ route('secret.admin.login.store') }}" class="auth-form" novalidate>
                    @csrf

                    @if ($errors->any())
                        <div class="auth-error" role="alert">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5"/><path d="M12 16.5h.01"/></svg>
                            <span>{{ $errors->first() }}</span>
                        </div>
                    @endif

                    <div class="form-field">
                        <label for="username">Username</label>
                        <input
                            type="text"
                            id="username"
                            name="username"
                            value="{{ old('username') }}"
                            placeholder="Masukkan username admin"
                            autocomplete="username"
                            autofocus
                            required
                        >
                        @error('username')
                            <span class="form-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-field">
                        <label for="password">Kata Sandi</label>
                        <div class="password-field">
                            <input
                                type="password"
                                id="password"
                                name="password"
                                placeholder="Masukkan password"
                                autocomplete="current-password"
                                required
                            >
                            <button type="button" class="password-toggle" id="togglePassword" aria-label="Tampilkan kata sandi" aria-pressed="false">
                                <svg id="eyeIcon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                            </button>
                        </div>
                        @error('password')
                            <span class="form-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <button type="submit" class="btn btn-espresso btn-block">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><path d="m10 17 5-5-5-5"/><path d="M15 12H3"/></svg>
                        Masuk Dashboard
                    </button>

                    <div class="auth-note">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2.5"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
                        <span>
                            Akses ini dilindungi CSRF dan validasi server. Jangan bagikan kredensial kepada pihak yang tidak berwenang.
                            @if (app()->environment('local'))
                                <br><strong>Demo lokal:</strong> <code>admin</code> / <code>SuratKilat@2026</code>
                            @endif
                        </span>
                    </div>
                </form>

                <div class="auth-footer">
                    <a href="{{ url('/') }}">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                        Kembali ke situs
                    </a>
                    <span class="auth-secure">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-3.5 8-10V5l-8-3-8 3v7c0 6.5 8 10 8 10Z"/><path d="m9 12 2 2 4-4"/></svg>
                        Secure login
                    </span>
                </div>
            </div>
        </section>
    </main>

    <script>
        (function () {
            var input = document.getElementById('password');
            var toggle = document.getElementById('togglePassword');
            var icon = document.getElementById('eyeIcon');

            toggle.addEventListener('click', function () {
                var show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                toggle.setAttribute('aria-pressed', show ? 'true' : 'false');
                toggle.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
                icon.innerHTML = show
                    ? '<path d="M9.9 4.2A10.6 10.6 0 0 1 12 4c6.5 0 10 8 10 8a18.4 18.4 0 0 1-2.1 3.2"/><path d="M6.6 6.6A18.6 18.6 0 0 0 2 12s3.5 8 10 8a10.5 10.5 0 0 0 5.4-1.5"/><path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="m2 2 20 20"/>'
                    : '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>';
            });
        })();
    </script>
</body>
</html>
