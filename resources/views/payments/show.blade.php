@extends('layouts.app')
@use('App\Support\Gizi')
@use('Carbon\Carbon')
@section('title', 'Pembayaran')
@section('content')
<div class="page-head">
  <div>
    <h1>Pembayaran</h1>
    <p class="muted">{{ $p->paket_nama }} · {{ $p->kode_referensi }}</p>
  </div>
</div>

<section class="card">
  <div class="row-between"><span class="muted">Total pembayaran</span><b class="big sm">{{ Gizi::rupiah($p->jumlah) }}</b></div>
  <p>Metode: <b>{{ $p->metode_nama }}{{ $p->bank_kode ? ' · ' . $p->bank_kode : '' }}</b></p>

  @if ($p->status === 'menunggu')
    <p class="muted">Selesaikan sebelum {{ Carbon::parse($p->kedaluwarsa_pada)->locale('id')->isoFormat('D MMM [pukul] HH.mm') }} WIB.</p>

    @if ($p->metode_kode === 'qris')
      <div class="qr-ph">QR contoh</div>
      <p>Scan dari aplikasi bank atau dompet digital.</p>
    @elseif ($p->metode_kode === 'gopay')
      <p>Buka aplikasi Gojek lalu konfirmasi pembayaran.</p>
    @else
      <p>Nomor Virtual Account {{ $p->bank_kode }}:</p>
      <p class="va">{{ $p->nomor_va }}</p>
    @endif

    <div class="notice">Mode uji coba: halaman ini belum terhubung ke payment gateway, jadi tidak ada uang yang dipotong.</div>
    @if ($ujiCoba)
      <form method="POST" action="{{ route('payments.confirm', $p->id) }}">@csrf<button class="btn btn-primary">Simulasikan Pembayaran Berhasil</button></form>
    @endif

  @elseif ($p->status === 'berhasil')
    <p><b class="good">Pembayaran berhasil.</b> Paket Premium kamu sudah aktif.</p>
    <a class="btn btn-primary" href="{{ route('coach') }}">Buka Coach</a>

  @else
    <p class="muted">Tagihan ini {{ $p->status === 'kedaluwarsa' ? 'sudah kedaluwarsa' : 'dibatalkan' }}.</p>
    <a class="btn btn-primary" href="{{ route('plans') }}">Pilih paket lagi</a>
  @endif
</section>
@endsection