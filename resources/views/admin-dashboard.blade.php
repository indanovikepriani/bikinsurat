@extends('layouts.admin')

@section('title', 'Admin Dashboard — bikinsurat')
@section('admin_title', 'Template Editor')
@section('admin_subtitle', 'Kelola template surat yang tersedia')

@section('content')
    @if (session('success'))
        <div class="flash-message success" role="status">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="flash-message error" role="alert">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5"/><path d="M12 16.5h.01"/></svg>
            {{ session('error') }}
        </div>
    @endif

    <div style="display:flex; align-items:flex-end; justify-content:space-between; gap:12px; margin:4px 0 14px; flex-wrap:wrap;">
        <div>
            <h2 style="font-family:var(--font-display); font-size:1.15rem; color:var(--espresso-dark); margin:0;">Metrik Validasi MVP</h2>
            <p class="muted" style="font-size:.8rem; margin:2px 0 0;">Ringkasan data Build–Measure–Learn untuk evaluasi produk BikinSurat di pasar Batam.</p>
        </div>
        <span class="badge badge-gold">Build • Measure • Learn</span>
    </div>

    <div class="admin-stats">
        <article class="admin-stat-card">
            <span class="admin-stat-icon">
                <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v5h6"/><path d="M9 13h6"/><path d="M9 17h6"/></svg>
            </span>
            <span>
                <span class="admin-stat-value">{{ $totalLetters }}</span>
                <span class="admin-stat-label">Total Draf Surat Dibuat ({{ $paidLetters }} lunas)</span>
            </span>
        </article>
        <article class="admin-stat-card">
            <span class="admin-stat-icon green">
                <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="M3 10h18"/><path d="M7 15h4"/></svg>
            </span>
            <span>
                <span class="admin-stat-value">{{ $paidTransactions }}</span>
                <span class="admin-stat-label">Transaksi QRIS Lunas (dari {{ $totalTransactions }}) · Rp {{ number_format($paidRevenue, 0, ',', '.') }}</span>
            </span>
        </article>
        <article class="admin-stat-card">
            <span class="admin-stat-icon">
                <svg width="21" height="21" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="m12 2 3.1 6.3 6.9 1-5 4.9 1.2 6.8-6.2-3.2L5.8 21 7 14.2l-5-4.9 6.9-1L12 2z"/></svg>
            </span>
            <span>
                <span class="admin-stat-value">{{ number_format($averageRating, 1, ',', '.') }}</span>
                <span class="admin-stat-label">Rata-rata Rating Ulasan (dari {{ $totalTestimonials }} testimoni)</span>
            </span>
        </article>
        <article class="admin-stat-card">
            <span class="admin-stat-icon red">
                <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 11.5a8.4 8.4 0 0 1-8.5 8.5 8.5 8.5 0 0 1-3.8-.9L3 21l1.9-5.7a8.5 8.5 0 1 1 16.1-3.8Z"/><path d="M8 10h8"/><path d="M8 14h5"/></svg>
            </span>
            <span>
                <span class="admin-stat-value">{{ $pendingTestimonials }}</span>
                <span class="admin-stat-label">Testimoni Menunggu Moderasi</span>
            </span>
        </article>
    </div>

    <div class="admin-stats">
        <article class="admin-stat-card">
            <span class="admin-stat-icon">
                <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v5h6"/><path d="M9 13h6"/><path d="M9 17h6"/></svg>
            </span>
            <span>
                <span class="admin-stat-value" id="statTemplates">{{ $totalTemplates }}</span>
                <span class="admin-stat-label">Total Template Surat</span>
            </span>
        </article>
        <article class="admin-stat-card">
            <span class="admin-stat-icon">
                <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m3 17 6-6 4 4 8-8"/><path d="M15 7h6v6"/></svg>
            </span>
            <span>
                <span class="admin-stat-value">{{ $trendingCount }}</span>
                <span class="admin-stat-label">Template Trending</span>
            </span>
        </article>
        <article class="admin-stat-card">
            <span class="admin-stat-icon red">
                <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>
            </span>
            <span>
                <span class="admin-stat-value" id="statErrors">{{ $unresolvedLogs }}</span>
                <span class="admin-stat-label">Log Belum Selesai</span>
            </span>
        </article>
        <article class="admin-stat-card">
            <span class="admin-stat-icon green">
                <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><path d="M14 14h3v3h-3z"/><path d="M20 14v3"/><path d="M17 20h4"/></svg>
            </span>
            <span>
                <span class="admin-stat-value">{{ $paymentCount }}</span>
                <span class="admin-stat-label">Pembayaran Berhasil</span>
            </span>
        </article>
        <article class="admin-stat-card">
            <span class="admin-stat-icon">
                <svg width="21" height="21" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="m12 2 3.1 6.3 6.9 1-5 4.9 1.2 6.8-6.2-3.2L5.8 21 7 14.2l-5-4.9 6.9-1L12 2z"/></svg>
            </span>
            <span>
                <span class="admin-stat-value">{{ $pendingTestimonials }}</span>
                <span class="admin-stat-label">Testimoni Menunggu</span>
            </span>
        </article>
    </div>

    <section class="admin-panel active" data-panel="templates">
        <div class="admin-card">
            <div class="admin-card-head">
                <div>
                    <h2>Template Editor</h2>
                    <p>Kelola daftar surat yang tersedia untuk pengguna.</p>
                </div>
                <div class="admin-toolbar">
                    <div class="admin-search">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                        <input type="search" id="templateSearch" placeholder="Cari template..." aria-label="Cari template">
                    </div>
                    <button type="button" class="btn btn-espresso btn-sm" id="addTemplateBtn">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14"/><path d="M5 12h14"/></svg>
                        Tambah Template
                    </button>
                </div>
            </div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">ID</th>
                            <th scope="col">Nama Surat</th>
                            <th scope="col">Kategori</th>
                            <th scope="col">Status</th>
                            <th scope="col">Urutan</th>
                            <th scope="col">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="templateTableBody">
                        @forelse ($templates as $template)
                            <tr
                                data-id="{{ $template->id }}"
                                data-title="{{ $template->nama_surat }}"
                                data-category="{{ $template->kategori }}"
                                data-description="{{ $template->deskripsi }}"
                                data-icon="{{ $template->icon }}"
                                data-prompt="{{ $template->prompt_ai }}"
                                data-popular="{{ $template->is_popular ? '1' : '0' }}"
                                data-pinned="{{ $template->is_pinned ? '1' : '0' }}"
                                data-sort="{{ $template->sort_order }}"
                                data-update-url="{{ route('secret.admin.templates.update', $template) }}"
                            >
                                <td><span class="muted" style="font-size: .78rem;">#{{ $template->id }}</span></td>
                                <td>
                                    <span class="table-name">
                                        <span class="table-icon">@include('partials.icon', ['name' => $template->icon, 'size' => 16])</span>
                                        <span>{{ $template->nama_surat }}<small>{{ \Illuminate\Support\Str::limit($template->deskripsi, 54) }}</small></span>
                                    </span>
                                </td>
                                <td><span class="badge badge-gold">{{ $template->kategori }}</span></td>
                                <td>
                                    @if ($template->is_pinned)
                                        <span class="badge badge-gold" data-popular-badge>Pilihan Editor</span>
                                    @elseif ($template->is_popular)
                                        <span class="badge badge-gold" data-popular-badge>Trending</span>
                                    @else
                                        <span class="badge" data-popular-badge style="background: rgba(74,59,50,.06); border: 1px solid var(--line); color: var(--muted);">Reguler</span>
                                    @endif
                                </td>
                                <td><span class="muted" style="font-size: .78rem;">{{ $template->sort_order }}</span></td>
                                <td>
                                    <div class="admin-actions">
                                        <button type="button" class="icon-btn" data-edit aria-label="Edit {{ $template->nama_surat }}">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/><path d="m15 5 4 4"/></svg>
                                        </button>
                                        <form method="POST" action="{{ route('secret.admin.templates.destroy', $template) }}" onsubmit="return confirm('Hapus template {{ $template->nama_surat }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="icon-btn danger" aria-label="Hapus {{ $template->nama_surat }}">
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/></svg>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr class="admin-empty-row">
                                <td colspan="6">Belum ada template surat. Tambahkan template pertama.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="admin-card-body" style="border-top: 1px solid var(--line);">
                <div class="monitoring-meta" style="margin-top: 0;">
                    <span>Menampilkan <strong id="templateCount">{{ $totalTemplates }} template</strong></span>
                    <span class="admin-note" style="padding: 8px 12px;">Perubahan langsung tersimpan ke database.</span>
                </div>
            </div>
        </div>
    </section>

    <section class="admin-panel" data-panel="trending">
        <div class="admin-card">
            <form method="POST" action="{{ route('secret.admin.trending.update') }}">
                @csrf
                <div class="admin-card-head">
                    <div>
                        <h2>Trending Controller</h2>
                        <p>Tentukan surat yang tampil populer, pin di urutan atas, dan atur urutannya.</p>
                    </div>
                    <button type="submit" class="btn btn-gold btn-sm">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2Z"/><path d="M17 21v-8H7v8"/><path d="M7 3v5h8"/></svg>
                        Simpan Perubahan
                    </button>
                </div>
                <div class="admin-card-body">
                    <div class="trending-list" id="trendingList">
                        @forelse ($templates as $index => $template)
                            <div class="trending-item" data-template-id="{{ $template->id }}">
                                <span class="trending-rank">{{ str_pad($index + 1, 2, '0', STR_PAD_LEFT) }}</span>
                                <div class="trending-info">
                                    <strong>{{ $template->nama_surat }}</strong>
                                    <span>{{ $template->kategori }} · urutan {{ $template->sort_order }}</span>
                                </div>
                                <div class="trending-actions">
                                    <label class="switch" title="Tampilkan di trending">
                                        <input type="checkbox" name="templates[{{ $template->id }}][is_popular]" value="1" {{ $template->is_popular ? 'checked' : '' }} aria-label="Tampilkan {{ $template->nama_surat }} di trending">
                                        <span class="switch-track"></span>
                                    </label>
                                    <label class="switch" title="Pin sebagai pilihan editor">
                                        <input type="checkbox" name="templates[{{ $template->id }}][is_pinned]" value="1" {{ $template->is_pinned ? 'checked' : '' }} aria-label="Pin {{ $template->nama_surat }}">
                                        <span class="switch-track"></span>
                                    </label>
                                    <input type="number" class="admin-select" style="width: 82px;" name="templates[{{ $template->id }}][sort_order]" value="{{ $template->sort_order }}" min="0" max="9999" aria-label="Urutan {{ $template->nama_surat }}">
                                </div>
                            </div>
                        @empty
                            <div class="admin-note">Belum ada template untuk diatur.</div>
                        @endforelse
                    </div>
                    <div class="admin-note" style="margin-top: 18px;">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 9v4"/><path d="M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg>
                        Switch pertama = trending, switch kedua = pilihan editor. Urutan kecil tampil lebih dulu.
                    </div>
                </div>
            </form>
        </div>
    </section>

    <section class="admin-panel" data-panel="testimonials">
        <div class="admin-card">
            <div class="admin-card-head">
                <div>
                    <h2>Moderasi Testimoni</h2>
                    <p>Hanya testimoni berstatus disetujui yang tampil di halaman utama.</p>
                </div>
                <span class="badge badge-gold">{{ $testimonials->count() }} ulasan</span>
            </div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">Nama</th>
                            <th scope="col">Rating</th>
                            <th scope="col">Ulasan</th>
                            <th scope="col">Surat</th>
                            <th scope="col">Status</th>
                            <th scope="col">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($testimonials as $testimonial)
                            <tr>
                                <td><strong>{{ $testimonial->displayName() }}</strong><small class="muted" style="display:block;">{{ $testimonial->created_at->translatedFormat('d M Y') }}</small></td>
                                <td>{{ $testimonial->rating }}/5</td>
                                <td style="max-width:320px;">{{ \Illuminate\Support\Str::limit($testimonial->ulasan, 120) }}</td>
                                <td>{{ $testimonial->letter_title ?: '-' }}</td>
                                <td>
                                    @if ($testimonial->status === \App\Models\Testimonial::STATUS_APPROVED)
                                        <span class="badge badge-success">Disetujui</span>
                                    @elseif ($testimonial->status === \App\Models\Testimonial::STATUS_HIDDEN)
                                        <span class="badge">Disembunyikan</span>
                                    @else
                                        <span class="badge badge-gold">Menunggu</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="actions-cell">
                                        <form method="POST" action="{{ route('secret.admin.testimonials.status', $testimonial) }}">
                                            @csrf
                                            <input type="hidden" name="status" value="{{ \App\Models\Testimonial::STATUS_APPROVED }}">
                                            <button type="submit" class="btn btn-ghost btn-sm" @disabled($testimonial->status === \App\Models\Testimonial::STATUS_APPROVED)>Setujui</button>
                                        </form>
                                        <form method="POST" action="{{ route('secret.admin.testimonials.status', $testimonial) }}">
                                            @csrf
                                            <input type="hidden" name="status" value="{{ \App\Models\Testimonial::STATUS_HIDDEN }}">
                                            <button type="submit" class="btn btn-ghost btn-sm" @disabled($testimonial->status === \App\Models\Testimonial::STATUS_HIDDEN)>Sembunyikan</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6">Belum ada testimoni yang masuk.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <section class="admin-panel" data-panel="monitoring">
        <div class="admin-card">
            <div class="admin-card-head">
                <div>
                    <h2>Health Check</h2>
                    <p>Status layanan inti bikinsurat saat ini.</p>
                </div>
                <button type="button" class="btn btn-espresso btn-sm" id="runHealthCheck" data-health-url="{{ route('secret.admin.health') }}">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a9 9 0 1 1-2.6-6.4"/><path d="M21 3v6h-6"/></svg>
                    Jalankan Health Check
                </button>
            </div>
            <div class="admin-card-body">
                <div class="health-grid" id="healthGrid">
                    @foreach ($health['checks'] as $check)
                        <article class="health-card" data-health-key="{{ $check['key'] }}">
                            <div class="health-card-top">
                                <h3>{{ $check['label'] }}</h3>
                                <span class="status-dot {{ $check['status'] === 'operational' ? '' : ($check['status'] === 'down' ? 'down' : 'warn') }}"></span>
                            </div>
                            <strong data-health-status>{{ $check['status'] === 'operational' ? 'Operational' : ($check['status'] === 'down' ? 'Down' : 'Degraded') }}</strong>
                            <span class="health-meta">{{ $check['detail'] }}</span>
                        </article>
                    @endforeach
                </div>
                <div class="monitoring-meta">
                    <span>Health check terakhir: <strong id="lastHealthCheck">{{ \Illuminate\Support\Carbon::parse($health['checked_at'])->locale('id')->translatedFormat('H:i:s') }} WIB</strong></span>
                    <span>Endpoint: <strong>/secret-admin/health</strong></span>
                </div>
            </div>
        </div>

        <div class="admin-card">
            <div class="admin-card-head">
                <div>
                    <h2>System Error Monitoring</h2>
                    <p>Log error terbaru dari aplikasi dan integrasi eksternal.</p>
                </div>
                <div class="admin-toolbar">
                    <select class="admin-select" id="logFilter" aria-label="Filter level log">
                        <option value="all">Semua Level</option>
                        <option value="error">Error</option>
                        <option value="warning">Warning</option>
                        <option value="info">Info</option>
                    </select>
                    <form method="POST" action="{{ route('secret.admin.logs.clear') }}" onsubmit="return confirm('Bersihkan semua log error?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-ghost btn-sm">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/></svg>
                            Bersihkan
                        </button>
                    </form>
                </div>
            </div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">Waktu</th>
                            <th scope="col">Level</th>
                            <th scope="col">Pesan</th>
                            <th scope="col">Sumber</th>
                            <th scope="col">Status</th>
                            <th scope="col">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="logTableBody">
                        @forelse ($logs as $log)
                            <tr data-severity="{{ $log->level }}" data-resolved="{{ $log->resolved ? '1' : '0' }}">
                                <td><span class="muted" style="font-size: .78rem; white-space: nowrap;">{{ $log->created_at->locale('id')->translatedFormat('d M Y, H:i') }}</span></td>
                                <td>
                                    <span class="severity {{ $log->level }}">
                                        {{ $log->level }}
                                    </span>
                                </td>
                                <td><span class="log-message">{{ $log->message }}</span></td>
                                <td><span class="log-source">{{ $log->source ?: '-' }}</span></td>
                                <td>
                                    @if ($log->resolved)
                                        <span class="badge badge-gold">Selesai</span>
                                    @else
                                        <span class="badge" style="background: rgba(185,28,28,.08); border: 1px solid rgba(185,28,28,.18); color: #b91c1c;">Terbuka</span>
                                    @endif
                                </td>
                                <td>
                                    @if (! $log->resolved)
                                        <form method="POST" action="{{ route('secret.admin.logs.resolve', $log) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-ghost btn-sm">Tandai Selesai</button>
                                        </form>
                                    @else
                                        <span class="muted" style="font-size: .78rem;">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr class="admin-empty-row" data-log-empty>
                                <td colspan="6">Tidak ada log error. Sistem berjalan normal.</td>
                            </tr>
                        @endforelse
                        <tr class="admin-empty-row" data-log-filter-empty style="display: none;">
                            <td colspan="6">Tidak ada log yang cocok dengan filter.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <div class="modal-overlay" id="templateModal" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="templateModalTitle">
        <div class="modal">
            <div class="modal-head">
                <div>
                    <h2 id="templateModalTitle">Tambah Template</h2>
                    <p>Isi detail template surat yang akan dikelola.</p>
                </div>
                <button type="button" class="modal-close" data-modal-close aria-label="Tutup form template">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                </button>
            </div>
            <form id="templateForm" method="POST" action="{{ route('secret.admin.templates.store') }}">
                @csrf
                <input type="hidden" name="_method" id="templateMethod" value="">
                <input type="hidden" id="templateId">
                <div class="modal-body">
                    <div class="form-row">
                        <div class="form-field">
                            <label for="templateName">Nama Surat</label>
                            <input type="text" id="templateName" name="nama_surat" placeholder="Contoh: Surat Keterangan Usaha" required>
                        </div>
                        <div class="form-field">
                            <label for="templateCategory">Kategori</label>
                            <input type="text" id="templateCategory" name="kategori" placeholder="Contoh: Usaha" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-field">
                            <label for="templateIcon">Icon</label>
                            <select id="templateIcon" name="icon">
                                <option value="file">File</option>
                                <option value="briefcase">Briefcase</option>
                                <option value="heart">Heart</option>
                                <option value="store">Store</option>
                                <option value="mail">Mail</option>
                                <option value="logout">Logout</option>
                                <option value="request">Request</option>
                                <option value="map">Map</option>
                            </select>
                        </div>
                        <div class="form-field">
                            <label for="templateSort">Urutan</label>
                            <input type="number" id="templateSort" name="sort_order" value="0" min="0" max="9999">
                        </div>
                    </div>
                    <div class="form-field">
                        <label for="templateDescription">Deskripsi</label>
                        <input type="text" id="templateDescription" name="deskripsi" placeholder="Ringkasan singkat template">
                    </div>
                    <div class="form-field">
                        <label for="templatePrompt">Prompt AI</label>
                        <textarea id="templatePrompt" name="prompt_ai" rows="6" placeholder="Instruksi untuk AI dalam menyusun surat ini..."></textarea>
                    </div>
                    <div class="form-row">
                        <div class="form-field">
                            <label>Status Trending</label>
                            <label class="switch" style="margin-top: 4px;">
                                <input type="checkbox" id="templatePopular" name="is_popular" value="1">
                                <span class="switch-track"></span>
                            </label>
                        </div>
                        <div class="form-field">
                            <label>Pilihan Editor</label>
                            <label class="switch" style="margin-top: 4px;">
                                <input type="checkbox" id="templatePinned" name="is_pinned" value="1">
                                <span class="switch-track"></span>
                            </label>
                        </div>
                    </div>
                </div>
                <div class="modal-foot">
                    <button type="button" class="btn btn-ghost" data-modal-close>Batal</button>
                    <button type="submit" class="btn btn-gold">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2Z"/><path d="M17 21v-8H7v8"/><path d="M7 3v5h8"/></svg>
                        Simpan Template
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
