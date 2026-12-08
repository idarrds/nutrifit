@extends('layouts.app')
@use('App\Support\Gizi')
@use('Carbon\Carbon')
@section('title', 'Rencana & Review')
@section('content')
@php $akhir = $minggu->copy()->addDays(6); @endphp
<div class="page-head">
  <div>
    <h1>Rencana &amp; Review</h1>
    <p class="muted">Rencana makan dan review mingguan dari coachmu.</p>
  </div>
  <a class="btn btn-soft" href="{{ route('chat') }}">Buka Chat</a>
</div>

<div class="week-nav">
  <a class="btn btn-soft" href="{{ route('plan.mine', ['minggu' => $minggu->copy()->subWeek()->toDateString()]) }}">‹ Minggu lalu</a>
  <b>{{ $minggu->copy()->locale('id')->isoFormat('D MMM') }} – {{ $akhir->copy()->locale('id')->isoFormat('D MMM Y') }}</b>
  <a class="btn btn-soft" href="{{ route('plan.mine', ['minggu' => $minggu->copy()->addWeek()->toDateString()]) }}">Minggu depan ›</a>
</div>

@if ($plan)
  <section class="card">
    <div class="row-between"><h2>{{ $plan->judul }}</h2><small class="muted">Disusun {{ $plan->nama_tampilan }}</small></div>
    @if ($plan->catatan)<p class="muted">{{ $plan->catatan }}</p>@endif
    <div class="table-wrap">
      <table class="plan-table">
        <thead><tr><th>Hari</th>@foreach (Gizi::WAKTU as $l)<th>{{ $l }}</th>@endforeach</tr></thead>
        <tbody>
          @foreach (Gizi::HARI as $h => $nama)
            @php $tgl = $minggu->copy()->addDays($h - 1); @endphp
            <tr class="{{ $tgl->isToday() ? 'today' : '' }}">
              <th scope="row">{{ $nama }}<br><small class="muted">{{ $tgl->locale('id')->isoFormat('D MMM') }}</small></th>
              @foreach (Gizi::WAKTU as $k => $l)<td>{{ $menu[$h][$k] ?? '—' }}</td>@endforeach
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </section>
@else
  <section class="card">
    <p class="muted">Belum ada rencana makan untuk minggu ini. Coach menyusunnya tiap minggu. Kalau belum muncul, tanyakan lewat chat.</p>
  </section>
@endif

<h2 class="section-head">Review Mingguan</h2>
<section class="card">
  @forelse ($reviews as $rv)
    @php $a = Carbon::parse($rv->minggu_mulai)->locale('id'); @endphp
    <div class="{{ $loop->first ? '' : 'review' }}">
      <div class="row-between">
        <b>Minggu {{ $a->isoFormat('D MMM') }} – {{ $a->copy()->addDays(6)->isoFormat('D MMM') }}</b>
        <small class="muted">{{ $rv->nama_tampilan }}</small>
      </div>
      <p>{!! nl2br(e($rv->ringkasan)) !!}</p>
    </div>
  @empty
    <p class="muted">Review pertama akan muncul setelah coach menulisnya, biasanya setiap hari Minggu.</p>
  @endforelse
</section>
@endsection