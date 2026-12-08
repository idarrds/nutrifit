@extends('layouts.guest')
@section('title', 'Lupa Kata Sandi')
@section('content')
<div class="auth-card">
  <h1>Lupa Kata Sandi?</h1>
  <p class="muted">Masukkan email akunmu. Kami kirim tautan untuk membuat kata sandi baru.</p>
  @if (session('ok'))<div class="flash" role="status" style="margin-top:16px">{{ session('ok') }}</div>@endif
  <form method="POST" action="{{ route('password.email') }}" novalidate>
    @csrf
    <label class="field">Email
      <input type="email" name="email" value="{{ old('email') }}" placeholder="rania@contoh.id" autocomplete="email" required>
      @error('email')<span class="err">{{ $message }}</span>@enderror
    </label>
    <button class="btn btn-primary btn-block">Kirim Tautan</button>
  </form>
  <hr>
  <p class="center muted"><a href="{{ route('login') }}"><b>Kembali ke halaman masuk</b></a></p>
</div>
@endsection