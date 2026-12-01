@extends('layouts.app')

@section('title', 'Masuk — bikinsurat')
@section('meta_description', 'Masuk ke akun bikinsurat untuk menyimpan riwayat surat dan draf yang belum dibayar.')

@section('content')
<section class="auth-public-wrap">
  <div class="auth-public-card">
    <span class="section-eyebrow" style="margin:0 0 10px;">Area Pengguna</span>
    <h1>Masuk ke Akun Anda</h1>
    <p class="muted">Simpan riwayat surat, lanjutkan pembayaran, dan unduh dokumen yang sudah lunas.</p>

    @if ($errors->any())
      <div class="auth-error" role="alert">
        @foreach ($errors->all() as $error)
          <span>{{ $error }}</span>
        @endforeach
      </div>
    @endif

    <form method="POST" action="{{ route('login.store') }}" class="auth-form" novalidate>
      @csrf
      <div class="form-field">
        <label for="username">Username</label>
        <input type="text" id="username" name="username" value="{{ old('username') }}" placeholder="Masukkan username" required autofocus autocomplete="username">
      </div>
      <div class="form-field">
        <label for="password">Kata Sandi</label>
        <input type="password" id="password" name="password" placeholder="Masukkan kata sandi" required autocomplete="current-password">
      </div>
      <label class="auth-remember"><input type="checkbox" name="remember" value="1"> Ingat saya</label>
      <button type="submit" class="btn btn-gold btn-block">Masuk</button>
    </form>

    <p class="auth-switch">Belum punya akun? <a href="{{ route('register') }}">Daftar sekarang</a>.</p>
    <p class="auth-switch"><a href="{{ route('generator') }}">Lanjut tanpa login</a> — draf tetap bisa dibuat, namun tidak disimpan permanen.</p>
  </div>
</section>
@endsection
