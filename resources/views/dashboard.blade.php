@extends('layouts.app')
@use('App\Support\Gizi')
@section('title', 'Beranda')
@section('content')
@php
  $pct   = $goal->kalori_target ? $total['kalori'] / $goal->kalori_target : 0;
  $C     = 2 * M_PI * 52;
  $sisa  = $goal->kalori_target - $total['kalori'];
  $makro = [
    ['Protein',     $total['protein'], $goal->protein_target_g, 'green'],
    ['Karbohidrat', $total['karbo'],   $goal->karbo_target_g,   'clay'],
    ['Lemak',       $total['lemak'],   $goal->lemak_target_g,   'soft'],
  ];
@endphp

<div class="page-head">
  <div>
    <small class="muted">{{ $tgl->locale('id')->isoFormat('dddd, D MMMM Y') }}</small>
    <h1>Selamat {{ $sapaan }}, {{ Auth::user()->namaDepan() }}</h1>
  </div>
  <a class="btn btn-primary" href="{{ route('meals.create', ['tanggal' => $tanggal]) }}">+ Catat Makanan</a>
</div>

<section class="grid-2-1">
  <div class="card summary">
    <div class="ring">
      <svg viewBox="0 0 120 120" aria-hidden="true">
        <circle cx="60" cy="60" r="52" class="ring-bg"/>
        <circle cx="60" cy="60" r="52" class="ring-fg" stroke-dasharray="{{ $C }}" stroke-dashoffset="{{ $C * (1 - min($pct, 1)) }}" transform="rotate(-90 60 60)"/>
      </svg>
      <div class="ring-text">
        <b>{{ Gizi::id($total['kalori']) }}</b>
        <span>dari {{ Gizi::id($goal->kalori_target) }} kkal</span>
        <span>{{ $sisa >= 0 ? Gizi::id($sisa).' kkal tersisa' : Gizi::id(-$sisa).' kkal melebihi target' }}</span>
      </div>
    </div>
    <div class="macros">
      <div class="row-between"><h3>Ringkasan Hari Ini</h3><small class="muted">{{ round($pct * 100) }}% tercapai</small></div>
      @foreach ($makro as [$nama, $nilai, $target, $warna])
        <div class="macro">
          <div class="row-between"><span>{{ $nama }}</span><span class="muted">{{ Gizi::id($nilai) }} / {{ Gizi::id($target) }} g</span></div>
          <div class="bar"><i class="{{ $warna }}" style="width: {{ $target ? min(100, $nilai / $target * 100) : 0 }}%"></i></div>
        </div>
      @endforeach
    </div>
  </div>

  <aside class="card tint">
    <h3>Saran hari ini</h3>
    @if ($insight)
      <p>{{ $insight->isi }}</p>
      @if ($insight->label_aksi)<div class="row-between note"><small class="muted">Catatan harian</small><a href="{{ route('meals.create', ['tanggal' => $tanggal]) }}"><b>{{ $insight->label_aksi }}</b></a></div>@endif
    @else
      <p class="muted">Saran akan muncul setelah kamu mencatat makanan hari ini.</p>
    @endif
  </aside>
</section>

<div class="row-between section-head"><h2>Catatan Makan Hari Ini</h2><small class="muted">{{ $entries->count() }} waktu makan</small></div>
<section class="grid-2">
  @foreach (Gizi::WAKTU as $kode => $label)
    @php $e = $entries[$kode] ?? null; $baris = $e ? ($items[$e->id] ?? collect()) : collect(); @endphp
    <article class="card meal">
      <div class="row-between">
        <div>
          <h3>{{ $label }}</h3>
          <small class="muted">{{ $e && $e->jam ? ($e->status === 'rencana' ? 'Rencana ' : '').Gizi::jam($e->jam).' WIB' : 'Belum dicatat' }}</small>
        </div>
        <b class="kcal">{{ Gizi::id($baris->sum('kalori')) }} kkal</b>
      </div>
            <ul class="lines">
        @forelse ($baris as $b)
          <li>
            <span>{{ $b->nama_item }}</span>
            <span class="muted">{{ Gizi::id($b->kalori) }} kkal</span>
            <details class="edit">
              <summary>Ubah</summary>
              <div class="edit-body">
                <form method="POST" action="{{ route('meals.item.update', $b->id) }}">
                  @csrf
                  @method('PATCH')
                  <label class="muted" for="j{{ $b->id }}">Jumlah ({{ $b->satuan }})</label>
                  <input id="j{{ $b->id }}" type="number" name="jumlah" step="0.25" min="0.25" max="50" value="{{ (float) $b->jumlah }}" required>
                  <button class="btn btn-soft">Simpan</button>
                </form>
                <form method="POST" action="{{ route('meals.item.destroy', $b->id) }}" data-konfirmasi="Hapus {{ $b->nama_item }} dari catatan?">
                  @csrf
                  @method('DELETE')
                  <button class="link">Hapus</button>
                </form>
              </div>
            </details>
          </li>
        @empty
          <li class="muted">Belum ada makanan di sini.</li>
        @endforelse
      </ul>
      <div class="right"><a class="btn btn-soft" href="{{ route('meals.create', ['waktu' => $kode, 'tanggal' => $tanggal]) }}">+ Tambah</a></div>
    </article>
  @endforeach
</section>

<section class="card">
  <div class="row-between">
    <div>
      <h2>Tren Kalori Mingguan</h2>
      <small class="muted">Rata-rata minggu ini: {{ Gizi::id($rata) }} kkal/hari (target {{ Gizi::id($goal->kalori_target) }} kkal)</small>
    </div>
    <small class="legend"><i class="l-green"></i>Asupan <i class="l-clay"></i>Target {{ Gizi::id($goal->kalori_target) }}</small>
  </div>
  @include('partials.line', ['points' => $trend, 'target' => $goal->kalori_target, 'step' => 250, 'pad' => 100, 'label' => 'Tren kalori 7 hari terakhir'])
</section>
@endsection