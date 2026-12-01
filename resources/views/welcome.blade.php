@extends('layouts.app')

@section('title', 'bikinsurat — SuratKilat AI | Buat Surat Resmi Secepat Kilat')
@section('meta_description', 'Buat surat lamaran kerja, izin sakit, surat pernyataan, dan surat resmi lainnya dalam hitungan detik bersama SuratKilat AI. Gratis, rapi, formal, dan tanpa login.')

@section('content')
    <section class="hero-poster">
        <div class="container hero-grid">
            <div class="hero-copy">
                <span class="hero-eyebrow">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2l1.9 5.4L19.5 9l-5.6 1.6L12 16l-1.9-5.4L4.5 9l5.6-1.6L12 2z"/><path d="M19 14.5l.9 2.6 2.6.9-2.6.9-.9 2.6-.9-2.6-2.6-.9 2.6-.9.9-2.6z"/></svg>
                    SuratKilat AI
                </span>
                <h1 class="hero-title">Buat Surat Resmi <em>Secepat Kilat</em>, Rapi &amp; Formal</h1>
                <p class="hero-subtitle">
                    Cukup isi datamu, sistem menyusun surat lamaran, izin sakit, hingga surat pernyataan dengan kerangka resmi yang rapi. Tanpa login tetap bisa membuat surat; login tersedia untuk menyimpan riwayat di database.
                </p>
                <div class="hero-actions">
                    <a href="{{ route('generator') }}" class="btn btn-gold btn-lg">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/><path d="m15 5 4 4"/></svg>
                        Bikin Surat Sekarang
                    </a>
                    <a href="#kategori" class="btn btn-ghost-light btn-lg">Jelajahi Jenis Surat</a>
                </div>
                <div class="hero-stats">
                    <div class="stat">
                        <span class="stat-value">{{ $templates->count() }}+</span>
                        <span class="stat-label">Jenis Surat</span>
                    </div>
                    <div class="stat">
                        <span class="stat-value">&lt;60</span>
                        <span class="stat-label">Detik Per Surat</span>
                    </div>
                    <div class="stat">
                        <span class="stat-value">100%</span>
                        <span class="stat-label">Tanpa Login</span>
                    </div>
                </div>
            </div>
            <div class="hero-visual">
                <div class="letter-card">
                    <div class="letter-paper">
                        <div class="paper-head">
                            <span class="paper-tag">Surat Lamaran Kerja</span>
                            <span class="paper-date">{{ \Illuminate\Support\Carbon::now()->locale('id')->translatedFormat('d F Y') }}</span>
                        </div>
                        <div class="paper-line" style="--w: 46%"></div>
                        <div class="paper-line" style="--w: 100%"></div>
                        <div class="paper-line" style="--w: 94%"></div>
                        <div class="paper-line" style="--w: 100%"></div>
                        <div class="paper-line" style="--w: 72%"></div>
                        <div class="paper-line short"></div>
                        <div class="paper-seal">
                            <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2a3 3 0 0 0-3 3c0 1.5-1 2-2 2.5C5.5 8 5 9 5 10.5c0 2 1.5 3.5 3 4v3h8v-3c1.5-.5 3-2 3-4C19 9 18.5 8 17 7.5 16 7 15 6.5 15 5a3 3 0 0 0-3-3Z"/><path d="M5 20h14"/><path d="M7 17h10"/></svg>
                        </div>
                    </div>
                    <div class="chip chip-ai">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M13 2 3 14h7l-1 8 11-13h-8l1-7z"/></svg>
                        Disusun oleh AI
                    </div>
                    <div class="chip chip-formal">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                        Format Resmi
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="section" id="kategori">
        <div class="container">
            <div class="section-head">
                <span class="section-eyebrow">Pilih Jenis Surat</span>
                <h2 class="section-title">Mulai dari Template yang Tepat</h2>
                <p class="section-desc">Cari template dengan cepat, lihat yang sedang trending, lalu buka generator untuk mengisi datamu.</p>
            </div>

            <div class="search-panel">
                <div class="search-box">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                    <input type="search" id="templateSearch" placeholder="Cari surat, kategori, atau kebutuhanmu..." aria-label="Cari template surat">
                </div>
                <div class="category-chips" aria-label="Filter kategori">
                    <button type="button" class="chip-link active" data-category-filter="">Semua</button>
                    @foreach ($categories as $category)
                        <button type="button" class="chip-link" data-category-filter="{{ $category['name'] }}">{{ $category['name'] }} <span>{{ $category['count'] }}</span></button>
                    @endforeach
                </div>
            </div>

            @if ($trendingTemplates->isNotEmpty())
                <div class="trending-strip">
                    <div class="trending-strip-head">
                        <span class="section-eyebrow" style="margin: 0;">Trending Sekarang</span>
                        <span class="muted" style="font-size: .8rem;">Paling sering dipilih pengguna</span>
                    </div>
                    <div class="trending-mini-grid">
                        @foreach ($trendingTemplates->take(3) as $template)
                            <a href="{{ route('generator', ['template' => $template->id]) }}" class="trending-mini">
                                <span class="template-card-icon">@include('partials.icon', ['name' => $template->icon, 'size' => 18])</span>
                                <span>
                                    <strong>{{ $template->nama_surat }}</strong>
                                    <small>{{ $template->kategori }}</small>
                                </span>
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="template-grid" id="templateGrid">
                @foreach ($templates as $template)
                    <a
                        href="{{ route('generator', ['template' => $template->id]) }}"
                        class="template-card {{ $template->is_pinned ? 'pinned' : '' }}"
                        data-template-card
                        data-title="{{ $template->nama_surat }}"
                        data-category="{{ $template->kategori }}"
                        data-description="{{ $template->deskripsi }}"
                    >
                        @if ($template->is_pinned || $template->is_popular)
                            <span class="trending-ribbon">{{ $template->is_pinned ? 'Pilihan Editor' : 'Trending' }}</span>
                        @endif
                        <span class="template-card-icon">@include('partials.icon', ['name' => $template->icon, 'size' => 23])</span>
                        <span class="template-card-head">
                            <strong>{{ $template->nama_surat }}</strong>
                            <span class="badge badge-gold">{{ $template->kategori }}</span>
                        </span>
                        <span class="template-card-desc">{{ $template->deskripsi ?: 'Template surat resmi siap pakai dengan format administrasi Indonesia.' }}</span>
                        <span class="category-link">
                            Buat surat
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
                        </span>
                    </a>
                @endforeach
            </div>

            <div class="empty-state" id="templateEmpty" style="display: none;">
                <h3>Template tidak ditemukan</h3>
                <p>Coba kata kunci lain atau pilih kategori yang berbeda.</p>
            </div>
        </div>
    </section>

    <section class="section section-dark" id="cara-kerja">
        <div class="container">
            <div class="section-head">
                <span class="section-eyebrow">Tiga Langkah Mudah</span>
                <h2 class="section-title">Dari Ide ke Surat Siap Kirim</h2>
                <p class="section-desc">Tidak perlu belajar format administrasi. Ikuti tiga langkah sederhana berikut dan suratmu selesai dalam hitungan detik.</p>
            </div>
            <div class="steps-grid">
                <article class="step-card">
                    <h3>Pilih Jenis Surat</h3>
                    <p>Tentukan template yang paling sesuai — lamaran kerja, izin sakit, pernyataan, atau kategori lainnya.</p>
                </article>
                <article class="step-card">
                    <h3>Isi Data Singkat</h3>
                    <p>Lengkapi nama, tujuan surat, dan keterangan penting. Gunakan voice-to-text atau scan dokumen agar lebih cepat.</p>
                </article>
                <article class="step-card">
                    <h3>Unduh &amp; Kirim</h3>
                    <p>Draf tersimpan otomatis di browser. Tinjau, buka PDF setelah pembayaran QRIS, lalu kirim ke pihak tujuan.</p>
                </article>
            </div>
        </div>
    </section>

    <section class="section" id="testimoni">
        <div class="container">
            <div class="section-head">
                <span class="section-eyebrow">Testimoni Pengguna</span>
                <h2 class="section-title">Ulasan Nyata dari Pengguna</h2>
                <p class="section-desc">Testimoni ditampilkan dari database setelah disetujui admin. Silakan kunjungi halaman utama untuk mengirim ulasan.</p>
            </div>
        </div>
    </section>

    <section class="section section-alt" id="tentang">
        <div class="container about-grid">
            <div class="about-visual">
                <div class="about-doc">
                    <div class="paper-head">
                        <span class="paper-tag">Tentang bikinsurat</span>
                        <span class="paper-date">Sejak 2026</span>
                    </div>
                    <p class="about-quote">&ldquo;Administrasi seharusnya tidak menghalangi urusan pentingmu.&rdquo;</p>
                    <p class="muted" style="font-size: .86rem; line-height: 1.7;">
                        Kami percaya surat resmi yang baik tidak harus rumit. bikinsurat hadir untuk membuat proses itu cepat, terjangkau, dan bisa diakses siapa saja.
                    </p>
                    <div class="about-stats">
                        <div class="about-stat"><strong>2.4rb+</strong><span>Surat</span></div>
                        <div class="about-stat"><strong>4.9</strong><span>Rating</span></div>
                        <div class="about-stat"><strong>0</strong><span>Login</span></div>
                    </div>
                </div>
            </div>
            <div>
                <span class="section-eyebrow">About Us</span>
                <h2 class="section-title" style="text-align: left;">Dibuat untuk Memudahkan, Bukan Mempersulit</h2>
                <p class="section-desc" style="text-align: left;">
                    bikinsurat adalah platform pembuatan surat resmi berbasis AI yang dirancang untuk pelajar, pekerja, dan pelaku usaha di Indonesia. Semua proses berjalan tanpa akun, sehingga data pribadimu tetap berada di perangkatmu.
                </p>
                <ul class="about-list">
                    <li><span class="check-icon"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg></span> Format surat mengikuti kaidah administrasi Indonesia.</li>
                    <li><span class="check-icon"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg></span> Riwayat surat tersimpan lokal di browser, bukan di server.</li>
                    <li><span class="check-icon"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg></span> AI, voice-to-text, smart scanner, dan pencarian template.</li>
                    <li><span class="check-icon"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg></span> PDF final dapat dibuka setelah pembayaran QRIS.</li>
                </ul>
            </div>
        </div>
    </section>

    <section class="section" id="kontak">
        <div class="container">
            <div class="section-head">
                <span class="section-eyebrow">Contact Us</span>
                <h2 class="section-title">Ada Pertanyaan atau Masukan?</h2>
                <p class="section-desc">Tim kami siap membantu. Kirimkan pesanmu dan kami akan membalas pada hari kerja berikutnya.</p>
            </div>
            <div class="contact-grid">
                <div class="contact-info-card">
                    <h3>Mari Terhubung</h3>
                    <p>Kami terbuka untuk masukan fitur, kerja sama, maupun pertanyaan seputar penggunaan bikinsurat.</p>
                    <ul class="contact-list">
                        <li><span class="contact-icon"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="3"/><path d="m2 7 10 6 10-6"/></svg></span> halo@bikinsurat.id</li>
                        <li><span class="contact-icon"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 2 .7 2.9a2 2 0 0 1-.5 2.1L8.1 9.9a16 16 0 0 0 6 6l1.2-1.2a2 2 0 0 1 2.1-.5c.9.3 1.9.6 2.9.7a2 2 0 0 1 1.7 2Z"/></svg></span> +62 812 3456 7890</li>
                        <li><span class="contact-icon"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg></span> Yogyakarta, Indonesia</li>
                        <li><span class="contact-icon"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span> Senin – Jumat, 09.00 – 17.00 WIB</li>
                    </ul>
                </div>
                <form class="contact-form" id="contactForm" novalidate>
                    <div class="form-row">
                        <div class="form-field">
                            <label for="contactName">Nama Lengkap</label>
                            <input type="text" id="contactName" name="name" placeholder="Contoh: Andi Pratama" required>
                        </div>
                        <div class="form-field">
                            <label for="contactEmail">Email</label>
                            <input type="email" id="contactEmail" name="email" placeholder="nama@email.com" required>
                        </div>
                    </div>
                    <div class="form-field">
                        <label for="contactSubject">Subjek</label>
                        <input type="text" id="contactSubject" name="subject" placeholder="Misal: Pertanyaan tentang template surat" required>
                    </div>
                    <div class="form-field">
                        <label for="contactMessage">Pesan</label>
                        <textarea id="contactMessage" name="message" placeholder="Tuliskan pesanmu di sini..." required></textarea>
                    </div>
                    <button type="submit" class="btn btn-espresso btn-block">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/></svg>
                        Kirim Pesan
                    </button>
                </form>
            </div>
        </div>
    </section>

    <section class="section" style="padding-top: 0;">
        <div class="container">
            <div class="cta-band">
                <div class="cta-band-copy">
                    <h2>Siap Membuat Surat Resmi Pertamamu?</h2>
                    <p>Gratis, tanpa login, dan selesai dalam hitungan detik. Mulai sekarang dan rasakan bedanya.</p>
                </div>
                <div class="hero-actions">
                    <a href="{{ route('generator') }}" class="btn btn-gold btn-lg">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/><path d="m15 5 4 4"/></svg>
                        Bikin Surat Sekarang
                    </a>
                    <a href="{{ route('history') }}" class="btn btn-ghost-light btn-lg">Lihat Riwayat</a>
                </div>
            </div>
        </div>
    </section>
@endsection

@php
    $templateSearchData = $templates->map(fn ($template) => [
        'title' => $template->nama_surat,
        'category' => $template->kategori,
        'description' => $template->deskripsi,
    ])->values();
@endphp

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/fuse.js@7.0.0/dist/fuse.min.js"></script>
<script>
    window.BIKINSURAT_HOME = {
        templates: @json($templateSearchData)
    };
</script>
<script src="{{ asset('js/welcome.js') }}"></script>
@endpush
