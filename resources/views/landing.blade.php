@extends('layouts.app')

@section('title', 'BikinSurat — AI & Smart Document Scanner Surat Resmi Batam')
@section('meta_description', 'Solusi AI/Bot dan Smart Document Scanner untuk UMKM Batam, pekerja kawasan FTZ, pelajar/mahasiswa, dan warga RT/RW. Susun surat resmi, pindai KTP, bayar QRIS, dan pratinjau ber-watermark.')

@section('content')
<section class="hero-poster">
  <div class="container hero-grid">
    <div class="hero-copy">
      <span class="hero-eyebrow">AI &amp; Smart Document Scanner • Batam</span>
      <h1 class="hero-title">Surat Resmi Batam <em>Rapi, Cepat &amp; Siap Kirim</em></h1>
      <p class="hero-subtitle">Dibuat untuk UMKM Batam, pekerja kawasan industri/FTZ, pelajar &amp; mahasiswa, serta warga RT/RW. Pilih jenis surat, isi data lewat form terstruktur, suara, atau pindai dokumen — sistem menyusunnya ke kerangka surat resmi standar.</p>
      <div class="hero-actions">
        <a href="{{ route('generator') }}" class="btn btn-gold btn-lg">Bikin Surat Sekarang</a>
        <a href="#testimoni" class="btn btn-ghost-light btn-lg">Lihat Testimoni</a>
      </div>
      <div class="hero-stats">
        <div class="stat"><span class="stat-value">{{ $templates->count() }}+</span><span class="stat-label">Jenis Surat</span></div>
        <div class="stat"><span class="stat-value">OCR</span><span class="stat-label">Pindai KTP &amp; Dokumen</span></div>
        <div class="stat"><span class="stat-value">QRIS</span><span class="stat-label">Mikro-Transaksi</span></div>
      </div>
    </div>
    <div class="hero-visual"><div class="letter-card"><div class="letter-paper"><div class="paper-head"><span class="paper-tag">Pratinjau Resmi</span><span class="paper-date">{{ now()->locale('id')->translatedFormat('d F Y') }}</span></div><div class="paper-line" style="--w:52%"></div><div class="paper-line" style="--w:100%"></div><div class="paper-line" style="--w:94%"></div><div class="paper-line" style="--w:100%"></div><div class="paper-line" style="--w:74%"></div><div class="paper-seal"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 2l2.5 5 5.5.8-4 3.9.9 5.5-4.9-2.6-4.9 2.6.9-5.5-4-3.9 5.5-.8L12 2z"/></svg></div></div><div class="chip chip-ai">Kerangka Standar</div><div class="chip chip-formal">Watermark Pratinjau</div></div></div>
  </div>
</section>

<section class="section" style="padding-top: 10px;">
  <div class="container">
    <div class="access-note">
      @guest
        <strong>Tanpa login tetap bisa membuat surat Batam, mengedit data, dan menguji pembayaran QRIS.</strong>
        <span>Draf hanya tersimpan sementara di halaman ini. Silakan <a href="{{ route('register') }}">daftar</a> atau <a href="{{ route('login') }}">masuk</a> jika ingin menyimpan riwayat surat dan draf yang belum dibayar.</span>
      @else
        <strong>Selamat datang kembali, {{ auth()->user()->name }}.</strong>
        <span>Draf dan surat lunas Anda tersimpan di database. Lihat <a href="{{ route('history') }}">riwayat surat</a> untuk melanjutkan pembayaran atau mengunduh dokumen.</span>
      @endguest
    </div>
  </div>
</section>

<section class="section" id="segmen" style="padding-top: 0;">
  <div class="container">
    <div class="section-head"><span class="section-eyebrow">Untuk Siapa</span><h2 class="section-title">Dirancang untuk Kebutuhan Nyata di Batam</h2><p class="section-desc">SuratKilat AI membantu berbagai segmen warga dan pelaku usaha Batam menyelesaikan dokumen resmi tanpa ribet.</p></div>
    <div class="segment-grid">
      @foreach ($segments as $segment)
        <article class="segment-card">
          <span class="template-card-icon">@include('partials.icon', ['name' => $segment['icon'], 'size' => 21])</span>
          <strong>{{ $segment['name'] }}</strong>
          <span>{{ $segment['desc'] }}</span>
        </article>
      @endforeach
    </div>
  </div>
</section>

<section class="section" id="trending">
  <div class="container">
    <div class="section-head"><span class="section-eyebrow">Surat Populer di Batam</span><h2 class="section-title">Sedang Dicari</h2><p class="section-desc">Klik pintasan untuk langsung membuka form jenis surat yang relevan dengan kebutuhan Batam.</p></div>
    <div class="trending-mini-grid">
      @foreach($popularTemplates as $t)
      <a class="trending-mini" href="{{ route('generator', ['template'=>$t->slug]) }}"><span class="template-card-icon">@include('partials.icon',['name'=>$t->icon ?? 'document','size'=>18])</span><span><strong>{{ $t->nama_surat }}</strong><small>{{ $t->kategori }}</small></span><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg></a>
      @endforeach
    </div>
  </div>
</section>

<section class="section section-alt" id="kategori">
  <div class="container">
    <div class="section-head"><span class="section-eyebrow">Pilih Jenis Surat</span><h2 class="section-title">Cari Template yang Tepat</h2><p class="section-desc">Pencarian cepat berdasarkan judul, kategori, atau kebutuhan Anda di Batam. Setelah dipilih, isi data tanpa prompt bebas.</p></div>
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
    <div class="template-grid" id="templateGrid" style="margin-top:20px;">
      @foreach ($templates as $template)
        <a href="{{ route('generator', ['template'=>$template->slug]) }}" class="template-card" data-template-card data-title="{{ $template->nama_surat }}" data-category="{{ $template->kategori }}" data-description="{{ $template->deskripsi }}">
          <span class="template-card-icon">@include('partials.icon',['name'=>$template->icon ?? 'document','size'=>23])</span>
          <span class="template-card-head"><strong>{{ $template->nama_surat }}</strong><span class="badge badge-gold">{{ $template->kategori }}</span></span>
          <span class="template-card-desc">{{ $template->deskripsi ?: 'Template surat resmi siap pakai dengan kerangka administrasi Indonesia.' }}</span>
          <span class="category-link">Buat surat <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg></span>
        </a>
      @endforeach
    </div>
    <div class="empty-state" id="templateEmpty" style="display: none;"><h3>Template tidak ditemukan</h3><p>Coba kata kunci lain atau pilih kategori yang berbeda.</p></div>
  </div>
</section>

<section class="section" id="testimoni">
  <div class="container">
    <div class="section-head">
      <span class="section-eyebrow">Testimoni Pengguna</span>
      <h2 class="section-title">Ulasan Nyata dari Pengguna</h2>
      <p class="section-desc">Berikut ulasan pengguna BikinSurat dari Batam dan sekitarnya. Isi form singkat di bawah untuk berbagi pengalaman Anda.</p>
    </div>

    <div class="table-card" id="testimonialEmpty" @if (! $testimonials->isEmpty()) style="display: none;" @endif><div class="empty-state"><h3>Belum ada testimoni</h3><p>Jadilah pengguna pertama yang berbagi pengalaman menggunakan BikinSurat.</p></div></div>
    <div class="testimonial-grid" id="testimonialGrid" @if ($testimonials->isEmpty()) style="display: none;" @endif>
        @foreach ($testimonials as $testimonial)
          <article class="testimonial-card">
            <div class="stars" aria-label="Rating {{ $testimonial->rating }} dari 5 bintang">
              @for ($star = 1; $star <= 5; $star++)
                <svg class="{{ $star > $testimonial->rating ? 'star-off' : '' }}" width="17" height="17" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="m12 2 3.1 6.3 6.9 1-5 4.9 1.2 6.8-6.2-3.2L5.8 21 7 14.2l-5-4.9 6.9-1L12 2z"/></svg>
              @endfor
            </div>
            <p class="testimonial-quote">&ldquo;{{ $testimonial->ulasan }}&rdquo;</p>
            <div class="testimonial-author">
              <span class="avatar">{{ strtoupper(substr($testimonial->displayName(), 0, 2)) }}</span>
              <span>
                <span class="author-name">{{ $testimonial->displayName() }}</span>
                <span class="author-role">{{ $testimonial->letter_title ?: 'Pengguna BikinSurat' }}</span>
              </span>
            </div>
          </article>
        @endforeach
    </div>

    <div class="testimonial-summary" id="testimonialSummary" data-count="{{ $testimonialCount }}" data-average="{{ $testimonialAverage }}">
      <span class="stars" aria-hidden="true" id="testimonialSummaryStars">
        @for ($star = 1; $star <= 5; $star++)
          <svg class="{{ $star > round($testimonialAverage) ? 'star-off' : '' }}" width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="m12 2 3.1 6.3 6.9 1-5 4.9 1.2 6.8-6.2-3.2L5.8 21 7 14.2l-5-4.9 6.9-1L12 2z"/></svg>
        @endfor
      </span>
      <span><strong id="testimonialAverageText">{{ number_format($testimonialAverage, 1, ',', '.') }} / 5</strong> dari <span id="testimonialCountText">{{ $testimonialCount }}</span> ulasan</span>
    </div>

    <form class="testimonial-form" id="testimonialForm" novalidate>
      @auth
        <input type="hidden" id="testimonialName" name="nama" value="{{ auth()->user()->name }}">
      @else
        <div class="form-field"><label for="testimonialName">Nama Tampil (opsional)</label><input type="text" id="testimonialName" name="nama" placeholder="Contoh: Andi Pratama"></div>
      @endauth
      <fieldset class="star-rating">
        <legend>Rating Anda</legend>
        @for ($star = 5; $star >= 1; $star--)
          <input type="radio" id="landingStar{{ $star }}" name="rating" value="{{ $star }}" {{ $star === 5 ? 'checked' : '' }}>
          <label for="landingStar{{ $star }}" aria-label="{{ $star }} bintang" title="{{ $star }} bintang">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="m12 2 3.1 6.3 6.9 1-5 4.9 1.2 6.8-6.2-3.2L5.8 21 7 14.2l-5-4.9 6.9-1L12 2z"/></svg>
          </label>
        @endfor
      </fieldset>
      <div class="form-field"><label for="testimonialComment">Ulasan Singkat</label><textarea id="testimonialComment" name="ulasan" rows="3" maxlength="1000" placeholder="Ceritakan pengalaman Anda menggunakan BikinSurat..." required></textarea></div>
      <button type="submit" class="btn btn-espresso">Kirim Testimoni</button>
      <span id="testimonialFormStatus" class="muted" style="font-size:.82rem;"></span>
      <p class="muted" style="font-size:.78rem; margin:0;">Ulasan disimpan ke database. Ulasan yang disetujui akan tampil di halaman ini, termasuk setelah halaman dimuat ulang.</p>
    </form>
  </div>
</section>

<section class="section section-alt">
  <div class="container">
    <div class="cta-band">
      <div class="cta-band-copy">
        <h2>Siap Menyusun Surat Resmi untuk Kebutuhan Anda di Batam?</h2>
        <p>Pilih template Batam, isi data atau pindai dokumen, tinjau pratinjau ber-watermark, lalu bayar QRIS untuk membuka PDF tanpa watermark.</p>
      </div>
      <div class="hero-actions">
        <a href="{{ route('generator') }}" class="btn btn-gold btn-lg">Bikin Surat Sekarang</a>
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
    window.BIKINSURAT_HOME = { templates: @json($templateSearchData) };
    window.BIKINSURAT_TESTIMONIAL = {
        storeUrl: @json(route('api.testimonials.store')),
        csrfToken: @json(csrf_token())
    };
</script>
<script src="{{ asset('js/welcome.js') }}"></script>
<script src="{{ asset('js/testimonials.js') }}"></script>
@endpush
