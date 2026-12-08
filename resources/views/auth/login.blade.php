@extends('layouts.guest')
@section('title', 'Masuk')
@section('content')
<div class="auth-card">
  <h1>Masuk ke Jurnalmu</h1>
  <p class="muted">Lanjutkan catatan makan harian dan pantau progres nutrisimu.</p>
    @if (session('ok'))<div class="flash" role="status" style="margin-top:16px">{{ session('ok') }}</div>@endif
  <form method="POST" action="{{ route('login') }}" novalidate>
    @csrf
    <label class="field">Email
      <input type="email" name="email" value="{{ old('email') }}" placeholder="rania@contoh.id" autocomplete="email" required>
      @error('email')<span class="err">{{ $message }}</span>@enderror
    </label>
    <label class="field">
      <span class="row-between">Kata Sandi <a href="{{ route('password.request') }}" class="small">Lupa kata sandi?</a>
      <span class="pass">
        <input type="password" id="pw" name="password" placeholder="Masukkan kata sandi" autocomplete="current-password" required>
        <button type="button" data-toggle-pass="pw" aria-label="Tampilkan kata sandi">👁</button>
      </span>
      @error('password')<span class="err">{{ $message }}</span>@enderror
    </label>
    <button class="btn btn-primary btn-block">Masuk</button>
  </form>
  <hr>
  <p class="center muted">Belum punya akun? <a href="{{ route('register') }}"><b>Daftar sekarang</b></a></p>
</div>
@endsection