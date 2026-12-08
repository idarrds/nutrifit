@extends('layouts.guest')
@section('title', 'Kata Sandi Baru')
@section('content')
<div class="auth-card">
  <h1>Buat Kata Sandi Baru</h1>
  <p class="muted">Pilih kata sandi yang belum pernah kamu pakai di tempat lain.</p>
  <form method="POST" action="{{ route('password.update') }}" novalidate>
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <label class="field">Kata Sandi Baru
      <input type="password" name="password" placeholder="Minimal 8 karakter" autocomplete="new-password" required>
      @error('password')<span class="err">{{ $message }}</span>@enderror
    </label>
    <label class="field">Ulangi Kata Sandi
      <input type="password" name="password_confirmation" autocomplete="new-password" required>
    </label>
    <button class="btn btn-primary btn-block">Simpan Kata Sandi</button>
  </form>
</div>
@endsection