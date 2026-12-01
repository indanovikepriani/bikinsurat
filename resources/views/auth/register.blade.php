@extends('layouts.app')

@section('title', 'Daftar — bikinsurat')
@section('meta_description', 'Daftar akun bikinsurat untuk menyimpan riwayat surat dan draf yang belum dibayar.')

@section('content')
<section class="auth-public-wrap">
  <div class="auth-public-card">
    <span class="section-eyebrow" style="margin:0 0 10px;">Area Pengguna</span>
    <h1>Buat Akun Baru</h1>
    <p class="muted">Akun berperan sebagai <strong>user</strong>. Draf dan surat Anda tersimpan di database milik akun ini.</p>

    @if ($errors->any())
      <div class="auth-error" role="alert">
        @foreach ($errors->all() as $error)
          <span>{{ $error }}</span>
        @endforeach
      </div>
    @endif

    <form method="POST" action="{{ route('register.store') }}" class="auth-form" novalidate>
      @csrf
      <div class="form-field">
        <label for="name">Nama Lengkap</label>
        <input type="text" id="name" name="name" value="{{ old('name') }}" placeholder="Contoh: Andi Pratama" required autofocus autocomplete="name">
      </div>
      <div class="form-field">
        <label for="username">Username</label>
        <input type="text" id="username" name="username" value="{{ old('username') }}" placeholder="Contoh: andi.pratama" required autocomplete="username">
      </div>
      <div class="form-field">
        <label for="password">Kata Sandi</label>
        <input type="password" id="password" name="password" placeholder="Minimal 8 karakter" required autocomplete="new-password">
      </div>
      <div class="form-field">
        <label for="password_confirmation">Konfirmasi Kata Sandi</label>
        <input type="password" id="password_confirmation" name="password_confirmation" placeholder="Ulangi kata sandi" required autocomplete="new-password">
      </div>
      <button type="submit" class="btn btn-gold btn-block">Daftar</button>
    </form>

    <p class="auth-switch">Sudah punya akun? <a href="{{ route('login') }}">Masuk sekarang</a>.</p>
    <p class="auth-switch"><a href="{{ route('generator') }}">Lanjut tanpa login</a> — tetap bisa membuat surat dan membayar QRIS.</p>
  </div>
</section>
@endsection
