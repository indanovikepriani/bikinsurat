@extends('layouts.app')

@section('title', 'Riwayat Surat — bikinsurat')
@section('meta_description', 'Lihat riwayat surat yang tersimpan di akun Anda, lanjutkan pembayaran, atau unduh dokumen yang sudah lunas.')

@php
$historyLetters = $letters->map(fn ($letter) => [
    'id' => $letter->id,
    'title' => $letter->title,
    'category' => $letter->category,
    'content' => $letter->content,
    'status' => $letter->status,
    'createdAt' => $letter->created_at->toIso8601String(),
])->values();
@endphp

@section('content')
    <section class="page-hero">
        <div class="container page-hero-inner">
            <div>
                <nav class="breadcrumb" aria-label="Breadcrumb">
                    <a href="{{ route('home') }}">Halaman Utama</a>
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                    <span>Riwayat Surat</span>
                </nav>
                <h1>Riwayat Suratmu</h1>
                <p>
                    @auth
                        Draf dan surat yang sudah lunas tersimpan di database akun Anda. Lanjutkan pembayaran atau unduh dokumen kapan saja.
                    @else
                        Riwayat surat hanya tersedia untuk pengguna yang sudah login. Sebagai tamu, Anda tetap dapat membuat surat dan membayar QRIS, tetapi draf tidak disimpan permanen.
                    @endauth
                </p>
            </div>
            <span class="page-hero-badge">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2.5"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
                @auth Tersimpan di akun @else Mode tamu @endauth
            </span>
        </div>
    </section>

    @guest
        <section class="history-section">
            <div class="container">
                <div class="access-note">
                    <strong>Ingin menyimpan riwayat surat?</strong>
                    <span><a href="{{ route('register') }}">Daftar</a> atau <a href="{{ route('login') }}">masuk</a> terlebih dahulu. Draf yang belum dibayar juga akan ikut tersimpan.</span>
                </div>
                <div class="table-card" style="margin-top:20px;">
                    <div class="empty-state">
                        <h3>Belum ada riwayat untuk tamu</h3>
                        <p>Anda tetap bisa <a href="{{ route('generator') }}">membuat surat tanpa login</a>. Setelah login, draf dan surat Anda tersimpan di halaman ini.</p>
                        <a href="{{ route('generator') }}" class="btn btn-gold">Bikin Surat Sekarang</a>
                    </div>
                </div>
            </div>
        </section>
    @else
        <section class="history-section">
            <div class="container">
                <div class="history-toolbar">
                    <div class="history-toolbar-left">
                        <span class="history-count">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6"/></svg>
                            <span id="historyCount">{{ $letters->count() }} surat</span>
                        </span>
                        <a href="{{ route('generator') }}" class="btn btn-espresso btn-sm">Buat Surat Baru</a>
                    </div>
                    <div class="history-toolbar-left" style="flex: 1; justify-content: flex-end;">
                        <div class="search-box">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                            <input type="search" id="historySearch" placeholder="Cari judul atau kategori surat..." aria-label="Cari riwayat surat">
                        </div>
                        <select class="admin-select" id="historyStatusFilter" aria-label="Filter status surat">
                            <option value="all">Semua Status</option>
                            <option value="paid">Lunas</option>
                            <option value="draft">Menunggu Pembayaran</option>
                        </select>
                    </div>
                </div>

                @if ($letters->isEmpty())
                    <div id="historyEmpty">
                        <div class="table-card">
                            <div class="empty-state">
                                <h3>Belum ada surat</h3>
                                <p>Surat yang Anda susun akan muncul di sini, termasuk draf yang belum dibayar.</p>
                                <a href="{{ route('generator') }}" class="btn btn-gold">Bikin Surat Sekarang</a>
                            </div>
                        </div>
                    </div>
                @else
                    <div id="historyContent">
                        <div class="table-card history-desktop">
                            <div class="table-wrap">
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th scope="col">Judul Surat</th>
                                            <th scope="col">Kategori</th>
                                            <th scope="col">Tanggal Pembuatan</th>
                                            <th scope="col">Status</th>
                                            <th scope="col">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody id="historyTableBody">
                                        @foreach ($letters as $letter)
                                            <tr data-history-row data-title="{{ $letter->title }}" data-category="{{ $letter->category }}" data-status="{{ $letter->status }}">
                                                <td>
                                                    <span class="doc-title">
                                                        <span class="doc-icon">
                                                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6"/></svg>
                                                        </span>
                                                        <span>{{ $letter->title }}</span>
                                                    </span>
                                                </td>
                                                <td><span class="badge badge-gold">{{ $letter->category ?: 'Umum' }}</span></td>
                                                <td><span class="muted">{{ $letter->created_at->translatedFormat('d F Y, H:i') }}</span></td>
                                                <td>
                                                    @if ($letter->isPaid())
                                                        <span class="badge badge-success">Lunas</span>
                                                    @else
                                                        <span class="badge badge-gold">Menunggu Pembayaran</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    <div class="actions-cell">
                                                        <button type="button" class="btn btn-ghost btn-sm" data-view="{{ $letter->id }}">Lihat Draf</button>
                                                        @unless ($letter->isPaid())
                                                            <a href="{{ route('generator', ['surat' => $letter->letter_id]) }}" class="btn btn-gold btn-sm">Lanjutkan</a>
                                                        @endunless
                                                        @if ($letter->isPaid())
                                                            <button type="button" class="btn btn-espresso btn-sm" data-download="{{ $letter->id }}">Unduh PDF</button>
                                                        @endif
                                                        <button type="button" class="icon-btn danger" data-delete="{{ $letter->id }}" data-url="{{ route('api.letters.destroy', $letter) }}" aria-label="Hapus {{ $letter->title }}">
                                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6v14a2 2 0 0 1-2-2H7a2 2 0 0 1-2-2V6"/></svg>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="history-mobile-cards">
                            @foreach ($letters as $letter)
                                <article class="history-card" data-history-row data-title="{{ $letter->title }}" data-category="{{ $letter->category }}" data-status="{{ $letter->status }}">
                                    <div class="history-card-head">
                                        <span class="doc-title"><span class="doc-icon">@include('partials.icon', ['name' => 'document', 'size' => 18])</span><span>{{ $letter->title }}<span class="doc-meta">{{ $letter->category ?: 'Umum' }}</span></span></span>
                                    </div>
                                    <span class="muted" style="font-size:.8rem;">{{ $letter->created_at->translatedFormat('d F Y, H:i') }}</span>
                                    <div>@if ($letter->isPaid()) <span class="badge badge-success">Lunas</span> @else <span class="badge badge-gold">Menunggu Pembayaran</span> @endif</div>
                                    <div class="actions-cell">
                                        <button type="button" class="btn btn-ghost btn-sm" data-view="{{ $letter->id }}">Lihat Draf</button>
                                        @unless ($letter->isPaid()) <a href="{{ route('generator', ['surat' => $letter->letter_id]) }}" class="btn btn-gold btn-sm">Lanjutkan</a> @endunless
                                        @if ($letter->isPaid()) <button type="button" class="btn btn-espresso btn-sm" data-download="{{ $letter->id }}">Unduh PDF</button> @endif
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </section>

        <div class="modal-overlay" id="draftModal" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="draftModalTitle">
            <div class="modal modal-wide">
                <div class="modal-head">
                    <div><h2 id="draftModalTitle">Draf Surat</h2><p id="draftModalMeta">Detail surat tersimpan</p></div>
                    <button type="button" class="modal-close" data-modal-close aria-label="Tutup draf">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                    </button>
                </div>
                <div class="modal-body"><div class="draft-preview" id="draftPreview"></div></div>
                <div class="modal-foot"><button type="button" class="btn btn-ghost" data-modal-close>Tutup</button><button type="button" class="btn btn-gold" id="draftDownload">Unduh PDF</button></div>
            </div>
        </div>
    @endauth
@endsection

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="{{ asset('js/pdf-helper.js') }}"></script>
<script>
    window.BIKINSURAT_HISTORY = {
        letters: @json($historyLetters),
        csrfToken: @json(csrf_token()),
        generatorUrl: @json(route('generator'))
    };
</script>
<script src="{{ asset('js/history.js') }}"></script>
@endpush
