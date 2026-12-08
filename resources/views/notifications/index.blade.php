@extends('layouts.app')
@use('Carbon\Carbon')
@section('title', 'Notifikasi')
@section('content')
<div class="page-head">
  <div>
    <h1>Notifikasi</h1>
    <p class="muted">Kabar dari coach, jadwal, dan pembayaran.</p>
  </div>
  @if ($daftar->whereNull('dibaca_pada')->isNotEmpty())
    <form method="POST" action="{{ route('notifications.read') }}">@csrf<button class="btn btn-soft">Tandai semua dibaca</button></form>
  @endif
</div>

<section class="card notif-list">
  @forelse ($daftar as $n)
    <a href="{{ route('notifications.open', $n->id) }}" class="notif {{ $n->dibaca_pada ? '' : 'unread' }}">
      <b>{{ $n->judul }}</b>
      @if ($n->isi)<p class="muted">{{ $n->isi }}</p>@endif
      <small class="muted">{{ Carbon::parse($n->created_at)->locale('id')->diffForHumans() }}</small>
    </a>
  @empty
    <p class="muted" style="padding:20px">Belum ada notifikasi. Kabar dari coach dan pembayaran akan muncul di sini.</p>
  @endforelse
</section>
@endsection