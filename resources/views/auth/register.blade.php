@extends('layouts.guest')
@section('title', 'Daftar')
@section('content')
<div class="auth-card">
  <h1>Mulai Jurnal Nutrisimu</h1>
  <p class="muted">Catat makanan rumahan sehari-hari dengan tenang dan sesuai ritmemu.</p>
  <form method="POST" action="{{ route('register') }}" novalidate>
    @csrf
    <label class="field">Nama Lengkap
      <input type="text" name="nama_lengkap" value="{{ old('nama_lengkap') }}" placeholder="Rania Putri" autocomplete="name" required>
      @error('nama_lengkap')<span class="err">{{ $message }}</span>@enderror
    </label>
    <label class="field">Email
      <input type="email" name="email" value="{{ old('email') }}" placeholder="rania@contoh.id" autocomplete="email" required>
      @error('email')<span class="err">{{ $message }}</span>@enderror
    </label>
    <label class="field">Kata Sandi
      <span class="pass">
        <input type="password" id="pw" name="password" placeholder="Minimal 8 karakter" autocomplete="new-password" required>
        <button type="button" data-toggle-pass="pw" aria-label="Tampilkan kata sandi">👁</button>
      </span>
      @error('password')<span class="err">{{ $message }}</span>@enderror
    </label>
    <button class="btn btn-primary btn-block">Buat Akun</button>
    <p class="fine">Dengan mendaftar, kamu menyetujui Ketentuan Layanan dan Kebijakan Privasi Nutrifit.</p>
  </form>
  <hr>
  <p class="center muted">Sudah punya akun? <a href="{{ route('login') }}"><b>Masuk di sini</b></a></p>
</div>
@endsection