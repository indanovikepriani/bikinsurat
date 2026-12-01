@extends('layouts.app')

@section('title', 'Buat Surat Batam — BikinSurat')
@section('meta_description', 'Buat surat resmi untuk kebutuhan Batam dengan form dinamis, suara, OCR e-KTP, pratinjau watermark, QRIS, dan pengiriman.')

@section('content')
<section class="generator-hero">
  <div class="container generator-hero-inner">
    <div>
      <nav class="breadcrumb" aria-label="Breadcrumb"><a href="{{ route('home') }}">Halaman Utama</a><span>/</span><span>Buat Surat</span></nav>
      <h1>Penyusunan Surat <em>Zero-Prompt</em> untuk Batam</h1>
      <p>Pilih jenis surat yang relevan dengan kebutuhan Batam, isi data terstruktur atau pindai dokumen, lalu sistem menyusun draf ke kerangka surat resmi standar. Tidak ada prompt bebas.</p>
      @guest
        <p class="generator-note">Mode tamu: draf hanya tersimpan sementara di halaman ini. <a href="{{ route('register') }}">Daftar</a> atau <a href="{{ route('login') }}">masuk</a> untuk menyimpan riwayat, termasuk draf yang belum dibayar.</p>
      @else
        <p class="generator-note">Draf Anda tersimpan otomatis ke riwayat database. <a href="{{ route('history') }}">Lihat riwayat surat</a>.</p>
      @endguest
    </div>
    <span class="page-hero-badge">Batam • Zero-Prompt • OCR • QRIS</span>
  </div>
</section>

<section class="generator-section">
  <div class="container">
    <div class="generator-grid">
      <div class="generator-card">
        <div class="generator-card-head">
          <div><span class="section-eyebrow" style="margin:0 0 8px;">1. Smart Search & Trending</span><h2>Pilih Jenis Surat</h2><p>Cari berdasarkan judul/kategori/kata kunci. Klik surat populer Batam untuk langsung membuka form.</p></div>
          <span class="badge badge-gold" id="templateCountBadge">{{ $templates->count() }} template</span>
        </div>
        <div class="template-picker">
          <div class="search-box"><input type="search" id="generatorTemplateSearch" placeholder="Cari surat, mis. lamaran, sewa, domisili..." aria-label="Cari template"></div>
          <div class="trending-strip-head" style="margin:10px 0 8px;"><span class="section-eyebrow" style="margin:0;">Surat Populer / Sedang Dicari</span></div>
          <div class="trending-mini-grid" id="popularTemplates">
            @foreach($templates->whereIn('nama_surat',$popularNames)->take(3) as $t)
              <button type="button" class="trending-mini popular-template-btn" data-template-id="{{ $t->id }}"><span class="template-card-icon">@include('partials.icon',['name'=>$t->icon ?? 'document','size'=>18])</span><span><strong>{{ $t->nama_surat }}</strong><small>{{ $t->kategori }}</small></span></button>
            @endforeach
          </div>
          <div class="template-option-grid" id="templateOptionGrid">
            @foreach($templates as $template)
              <button type="button" class="template-option {{ ($selectedTemplateId ?? null)===$template->id ? 'selected':'' }}" data-template-id="{{ $template->id }}" data-template-name="{{ $template->nama_surat }}" data-template-category="{{ $template->kategori }}" data-template-description="{{ $template->deskripsi }}">
                <span class="template-option-icon">@include('partials.icon',['name'=>$template->icon ?? 'document','size'=>18])</span>
                <span><strong>{{ $template->nama_surat }}</strong><small>{{ $template->kategori }}</small></span>
              </button>
            @endforeach
          </div>
        </div>

        <div class="generator-card-head" style="margin-top:24px;">
          <div><span class="section-eyebrow" style="margin:0 0 8px;">2. Prompt Wizard</span><h2>Isi Data Surat</h2><p>Data tetap tersimpan saat pindah tab, edit ulang, atau generate ulang.</p></div>
        </div>

        <div class="form-mode-toggle" role="tablist" aria-label="Mode input">
          <button type="button" class="active" data-input-tab="manual">Form Manual</button>
          <button type="button" data-input-tab="voice">Suara (Voice-to-Text)</button>
          <button type="button" data-input-tab="ocr">Scan OCR</button>
        </div>

        <form id="letterGeneratorForm" class="generator-form" novalidate>
          <input type="hidden" id="templateId" name="template_id" value="{{ $selectedTemplateId ?: ($templates->first()->id ?? '') }}">
          <input type="hidden" id="generatorMode" name="mode" value="ai">

          <div class="form-row">
            <div class="form-field"><label for="toneStyle">Gaya Bahasa</label><select id="toneStyle" name="tone_style"><option value="formal">Formal</option><option value="modern">Modern</option><option value="inggris">Bahasa Inggris</option></select></div>
            <div class="form-field"><label for="activeFieldSelect">Kolom Tujuan Suara / OCR</label><select id="activeFieldSelect"><option value="">Otomatis: kolom terakhir / kolom pertama</option></select></div>
          </div>

          <div class="input-tab-panel" data-panel="voice" hidden>
            <div class="assistant-box">
              <strong>Voice-to-Text Inklusif</strong>
              <p class="muted">Tekan Rekam, ucapkan data dengan jelas. Contoh: "Nama saya Budi Santoso, alamat Perumahan Taman Baloi, RT 003 RW 005, Batam."</p>
              <div class="preview-actions" style="margin-top:10px;">
                <button type="button" class="btn btn-gold btn-sm" id="voiceStartBtn">Mulai Merekam</button>
                <button type="button" class="btn btn-ghost btn-sm" id="voiceStopBtn" disabled>Selesai Merekam</button>
                <span class="badge" id="voiceStatus" role="status" aria-live="polite">Siap merekam</span>
              </div>
              <p class="voice-help">Hasil suara otomatis mengganti isi kolom tujuan di atas. Target mengikuti kolom terakhir yang Anda klik/fokus; jika belum ada, sistem memilih kolom isi atau kolom teks pertama. Pastikan izin mikrofon aktif; fitur ini memerlukan koneksi HTTPS.</p>
              <div class="form-field" style="margin-top:10px;"><label for="voiceTranscript">Hasil Transkrip (dapat diedit)</label><textarea id="voiceTranscript" rows="4" placeholder="Transkrip suara akan tampil di sini..."></textarea></div>
              <button type="button" class="btn btn-espresso btn-sm" id="voiceApplyBtn">Terapkan Transkrip yang Diedit</button>
            </div>
          </div>

          <div class="input-tab-panel" data-panel="ocr" hidden>
            <div class="assistant-box">
              <strong>AI OCR & Smart Document Scanner</strong>
              <p class="muted">Unggah foto e-KTP/dokumen warga Batam. Sistem mengekstrak field yang cocok (NIK, nama, alamat) dan Anda tetap bisa mengeditnya.</p>
              <div class="form-row">
                <div class="form-field"><label for="ocrFile">Unggah Dokumen/Identitas</label><input type="file" id="ocrFile" accept="image/*"></div>
                <div class="form-field"><label>Pratinjau Gambar</label><div id="ocrPreview" class="ocr-preview muted">Belum ada gambar.</div></div>
              </div>
              <div class="preview-actions"><button type="button" class="btn btn-gold btn-sm" id="ocrScanBtn">Proses Pindai OCR</button><span class="badge" id="ocrStatus">Menunggu</span></div>
              <div class="form-field" style="margin-top:10px;"><label for="ocrResult">Hasil Ekstraksi</label><textarea id="ocrResult" rows="4" readonly placeholder="Hasil ekstraksi akan tampil di sini..."></textarea></div>
            </div>
          </div>

          <details class="kop-details"><summary>Kop Surat / Instansi (Opsional)</summary>
            <div class="form-row" style="margin-top:12px;"><div class="form-field"><label for="kopNama">Nama Instansi</label><input id="kopNama" data-kop="nama_instansi" type="text"></div><div class="form-field"><label for="kopTelepon">Telepon</label><input id="kopTelepon" data-kop="telepon" type="text"></div></div>
            <div class="form-row"><div class="form-field"><label for="kopAlamat">Alamat Instansi</label><input id="kopAlamat" data-kop="alamat_instansi" type="text"></div><div class="form-field"><label for="kopEmail">Email</label><input id="kopEmail" data-kop="email" type="text"></div></div>
          </details>

          <div id="dynamicFormFields" class="dynamic-form-fields"></div>
          <div class="generator-submit">
            <button type="submit" class="btn btn-gold btn-lg" id="generateBtn">Susun Draf Surat</button>
            <span class="muted" style="font-size:.8rem;">Kerangka surat standar, tanpa prompt bebas.</span>
          </div>
        </form>
      </div>

      <aside class="generator-preview">
        <div class="preview-sticky">
          <div class="generator-card-head"><div><span class="section-eyebrow" style="margin:0 0 8px;">3. Pratinjau & Pembayaran</span><h2>Pratinjau Dokumen</h2><p>Watermark tampil selama belum lunas. Edit Ulang / Sesuaikan Data mempertahankan data.</p></div><span class="badge" id="engineBadge">Menunggu</span></div>
          <div class="paper-preview" id="paperPreview"><div class="preview-watermark" id="previewWatermark" aria-hidden="true">PRATINJAU BIKINSURAT</div><div class="preview-placeholder"><h3>Pratinjau Dokumen Akan Tampil di Sini</h3><p>Pilih jenis surat, isi data, lalu klik "Susun Draf Surat".</p></div></div>
          <div class="preview-actions" id="previewActions" hidden>
            <button type="button" class="btn btn-ghost btn-sm" id="editUlangBtn">Edit Ulang / Sesuaikan Data</button>
            <button type="button" class="btn btn-ghost btn-sm" id="copyLetterBtn">Salin Teks Mentah</button>
            <button type="button" class="btn btn-gold btn-sm" id="openPaymentBtn">Lanjutkan ke Pembayaran QRIS</button>
          </div>
          <div class="preview-status" id="previewStatus" hidden></div>

          <div class="assistant-box" id="postPaymentBox" hidden>
            <strong>Status Pembayaran: <span id="paidStatusText" class="badge badge-gold">Belum Lunas</span></strong>
            <p class="muted" id="postPaymentInfo">Setelah lunas, watermark hilang dan fitur unduh/kirim aktif.</p>
            <div class="preview-actions" style="margin-top:10px;">
              <button type="button" class="btn btn-espresso btn-sm" id="downloadPdfBtn" disabled>Unduh PDF</button>
            </div>
            <div class="form-row" style="margin-top:10px;"><div class="form-field"><label for="waNumber">Nomor WhatsApp</label><input id="waNumber" type="text" placeholder="62812xxxx"></div><div class="form-field"><label for="emailTarget">Email Tujuan</label><input id="emailTarget" type="email" placeholder="nama@email.com"></div></div>
            <div class="preview-actions"><button type="button" class="btn btn-ghost btn-sm" id="sendWaBtn" disabled>Kirim WhatsApp</button><button type="button" class="btn btn-ghost btn-sm" id="sendEmailBtn" disabled>Kirim Email</button></div>
            <div id="deliveryStatus" class="muted" style="margin-top:8px;font-size:.82rem;"></div>
            <hr style="border:none;border-top:1px solid var(--line);margin:14px 0;">
            <strong>Testimoni</strong>
            <div class="form-field"><label for="testiName">Nama Tampil (opsional)</label><input id="testiName" type="text" @auth value="{{ auth()->user()->name }}" @endauth></div>
            <fieldset class="star-rating" id="testiRating">
              <legend>Rating (1-5 bintang)</legend>
              @for ($star = 5; $star >= 1; $star--)
                <input type="radio" id="testiStar{{ $star }}" name="testi_rating" value="{{ $star }}" {{ $star === 5 ? 'checked' : '' }}>
                <label for="testiStar{{ $star }}" aria-label="{{ $star }} bintang" title="{{ $star }} bintang">
                  <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="m12 2 3.1 6.3 6.9 1-5 4.9 1.2 6.8-6.2-3.2L5.8 21 7 14.2l-5-4.9 6.9-1L12 2z"/></svg>
                </label>
              @endfor
            </fieldset>
            <div class="form-field"><label for="testiComment">Ulasan Singkat</label><textarea id="testiComment" rows="3" maxlength="1000" placeholder="Ceritakan pengalaman Anda..."></textarea></div>
            <div class="preview-actions"><button type="button" class="btn btn-gold btn-sm" id="submitTestiBtn" disabled>Kirim Testimoni</button><a href="{{ route('home') }}" class="btn btn-ghost btn-sm" id="backHomeBtn">Kembali ke Halaman Utama</a></div>
            <div id="testiStatus" class="muted" style="margin-top:8px;font-size:.82rem;"></div>
          </div>
        </div>
      </aside>
    </div>
  </div>
</section>

<div class="modal-overlay" id="paymentModal" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="paymentModalTitle">
  <div class="modal"><div class="modal-head"><div><h2 id="paymentModalTitle">QRIS Mikro-Transaksi</h2><p>Nominal Rp 2.000 - Rp 5.000. Simulasi verifikasi otomatis mengubah status menjadi lunas.</p></div><button type="button" class="modal-close" data-modal-close aria-label="Tutup">Ã—</button></div>
  <div class="modal-body">
    <p class="muted">Status: <span id="paymentFlowStatus" class="badge badge-gold">Menunggu</span></p>
    <div class="payment-amounts" role="group" aria-label="Nominal"><button type="button" class="amount-option active" data-amount="2000">Rp 2.000</button><button type="button" class="amount-option" data-amount="3000">Rp 3.000</button><button type="button" class="amount-option" data-amount="5000">Rp 5.000</button></div>
    <button type="button" class="btn btn-gold btn-block" id="createQrisBtn">Buat QRIS</button>
    <div class="qr-box" id="qrBox" hidden><div id="qrisCanvas" class="qris-canvas"></div><p class="qr-payload" id="qrPayload"></p><span class="payment-status" id="paymentStatus">Menunggu pembayaran...</span><button type="button" class="btn btn-ghost btn-sm" id="simulatePaymentBtn">Simulasikan Pembayaran Berhasil</button></div>
  </div></div>
</div>

<div class="chatbot-widget" id="chatbotWidget">
  <button type="button" class="chatbot-toggle" id="chatbotToggle" aria-expanded="false">Asisten BikinSurat</button>
  <div class="chatbot-panel" id="chatbotPanel" hidden>
    <div class="chatbot-head"><strong>Asisten Interaktif</strong><button type="button" class="btn btn-ghost btn-sm" id="chatbotClose">Tutup</button></div>
    <div class="chatbot-messages" id="chatbotMessages"></div>
    <form id="chatbotForm" class="chatbot-form"><input id="chatbotInput" type="text" placeholder="Tanya surat Batam atau data yang dibutuhkan..." aria-label="Pesan asisten"><button type="submit" class="btn btn-gold btn-sm">Kirim</button></form>
  </div>
</div>
@endsection

@php
$templateSearchData = $templates->map(fn($template)=>[
  'id'=>$template->id,'slug'=>$template->slug,'name'=>$template->nama_surat,'category'=>$template->kategori,
  'description'=>$template->deskripsi,'icon'=>$template->icon ?? 'document','form_schema'=>$template->resolvedFormSchema(),
])->values();
$draftLetterData = $draftLetter ? [
  'id' => $draftLetter->letter_id,
  'title' => $draftLetter->title,
  'category' => $draftLetter->category,
  'content' => $draftLetter->content,
  'structured' => $draftLetter->structured,
  'engine' => 'database',
  'isPaid' => $draftLetter->isPaid(),
  'templateId' => $draftLetter->template_id,
  'formData' => $draftLetter->form_data,
  'kopData' => $draftLetter->kop_data,
  'tone' => $draftLetter->tone_style,
  'paymentOrderId' => $draftLetter->payment_order_id,
] : null;
@endphp

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/fuse.js@7.0.0/dist/fuse.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
<script>
window.BIKINSURAT_GENERATOR = {
  templates: @json($templateSearchData),
  selectedTemplateId: {{ $selectedTemplateId ?: 'null' }},
  isAuthenticated: {{ auth()->check() ? 'true' : 'false' }},
  draftLetter: @json($draftLetterData),
  generateUrl: @json(route('api.letter.generate')),
  paymentUrl: @json(route('api.payment.qris')),
  testimonialUrl: @json(route('api.testimonials.store')),
  historyUrl: @json(route('history')),
  csrfToken: @json(csrf_token())
};
</script>
<script src="{{ asset('js/services/letterService.js') }}"></script>
<script src="{{ asset('js/services/voiceService.js') }}"></script>
<script src="{{ asset('js/services/ocrService.js') }}"></script>
<script src="{{ asset('js/services/paymentService.js') }}"></script>
<script src="{{ asset('js/services/deliveryService.js') }}"></script>
<script src="{{ asset('js/pdf-helper.js') }}"></script>
<script src="{{ asset('js/generator.js') }}"></script>
@endpush

