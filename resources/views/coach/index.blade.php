@extends('layouts.app')
@use('App\Support\Gizi')
@use('Carbon\Carbon')
@section('title', 'Coach')
@section('content')
<div class="page-head">
  <div>
    <h1>Konsultasi dengan Coach Gizi</h1>
    <p class="muted">Berdiskusi langsung dengan ahli gizi bersertifikat yang memahami kebiasaan makan sehari-hari di Indonesia.</p>
  </div>
    @if ($premium)
    <div class="actions">
      <a class="btn btn-soft" href="{{ route('plan.mine') }}">Rencana &amp; Review</a>
      <a class="btn btn-primary" href="{{ route('chat') }}">Buka Percakapan</a>
    </div>
  @else
    <a class="btn btn-primary" href="{{ route('plans') }}">Lihat Paket Premium</a>
  @endif
</div>

@if ($premium)
  <div class="card tint row-between">
    <span>Paket Premium aktif sampai <b>{{ Carbon::parse($premium->berakhir_pada)->locale('id')->isoFormat('D MMMM Y') }}</b>.</span>
    <a href="{{ route('plans') }}"><b>Kelola paket</b></a>
  </div>
@else
  <section class="paywall">
    <div class="mock" aria-hidden="true"><small class="muted">Rencana Makan Personal</small><b>Minggu 1 - Defisit Lembut</b><p>Sarapan: Bubur ayam tanpa cakwe, ikan bakar &amp; lalapan</p></div>
    <div class="paywall-cta">
      <span class="badge">Pratinjau Akun Gratis</span>
      <h3>Ruang Pendampingan Coach Premium</h3>
      <p class="muted">Upgrade saat kamu siap didampingi langsung lewat chat, jadwal video call, rencana makan personal, dan review mingguan.</p>
      <a class="btn btn-primary" href="{{ route('plans') }}">Buka Akses Coach</a>
    </div>
    <div class="mock" aria-hidden="true"><small class="muted">Video Call</small><b>6 Desember · 10.00 WIB</b><p>Sesi 30 menit bersama coach</p></div>
  </section>
@endif

<h2 class="section-head">Perbandingan Gratis vs Premium</h2>
<table class="compare">
  <thead><tr><th>Fitur Utama</th><th>Gratis</th><th>Premium</th></tr></thead>
  <tbody>
    <tr><td>Catat kalori, foto piring &amp; makronutrisi harian</td><td>Tersedia</td><td>Tersedia</td></tr>
    <tr><td>Chat langsung dengan coach gizi bersertifikat</td><td>—</td><td>Tanpa batas</td></tr>
    <tr><td>Jadwal video call konsultasi 1–on–1</td><td>—</td><td>2 sesi per bulan</td></tr>
    <tr><td>Rencana makan personal sesuai selera lokal</td><td>—</td><td>Disusun tiap minggu</td></tr>
    <tr><td>Review mingguan atas catatan makananmu</td><td>—</td><td>Setiap hari Minggu</td></tr>
  </tbody>
</table>

<div class="row-between section-head">
  <h2>Direktori Coach Gizi</h2>
  <div class="chips">
    <a class="chip {{ ! $aktif ? 'on' : '' }}" href="{{ route('coach') }}">Semua</a>
    @foreach ($kategori as $k)
      <a class="chip {{ $aktif === $k->kode ? 'on' : '' }}" href="{{ route('coach', ['kategori' => $k->kode]) }}">{{ $k->nama }}</a>
    @endforeach
  </div>
</div>

<section class="grid-3">
  @forelse ($coaches as $c)
    <article class="card coach">
      <div class="top-row">
        <span class="avatar">{{ mb_strtoupper(mb_substr(preg_replace('/^(dr\.|ns\.)\s*/i', '', $c->nama_tampilan), 0, 1)) }}</span>
        <div><b>{{ $c->nama_tampilan }}</b><br><span class="spes">{{ $c->spesialisasi }}</span></div>
      </div>
      <div class="meta"><span><span class="star">★</span> <b>{{ Gizi::id($c->rating_rata, 1) }}</b> ({{ Gizi::id($c->jumlah_ulasan) }} ulasan)</span><span class="muted">{{ $c->pengalaman_tahun }} tahun pengalaman</span></div>
      <p class="muted">{{ $c->deskripsi }}</p>
      <div class="foot row-between">
        <small>{{ Gizi::rupiah($c->harga_per_slot) }} / slot</small>
         @if ($premium)
    <div class="actions">
      <a class="btn btn-soft" href="{{ route('plan.mine') }}">Rencana &amp; Review</a>
      <a class="btn btn-primary" href="{{ route('chat') }}">Buka Percakapan</a>
    </div>
  @else
          <a class="btn btn-primary" href="{{ route('plans') }}">Chat Sekarang</a>
        @endif
      </div>
    </article>
  @empty
    <p class="muted">Belum ada coach di kategori ini.</p>
  @endforelse
</section>
@endsection