@extends('layouts.app')
@use('App\Support\Gizi')
@section('title', 'Progres')
@section('content')
<div class="page-head">
  <div>
    <h1>Progres &amp; Kebiasaan</h1>
    <p class="muted">Perubahan kecil yang dilakukan konsisten jauh lebih berarti daripada angka harian.</p>
  </div>
  <form method="POST" action="{{ route('progress.weight') }}" class="weigh">
    @csrf
    <input name="berat_kg" inputmode="decimal" placeholder="mis. 62,4" aria-label="Berat badan hari ini (kg)" required>
    <button class="btn btn-primary">Catat Berat Hari Ini</button>
  </form>
</div>
@error('berat_kg')<div class="flash err-box">{{ $message }}</div>@enderror

<section class="grid-3">
  <div class="card">
    <small class="muted">Berat Badan Terkini</small>
    @if ($terkini)
      <p class="big">{{ Gizi::id($terkini->berat_kg, 1) }} kg
        @if (! is_null($selisih))<small class="{{ $selisih <= 0 ? 'good' : 'warn' }}">{{ $selisih <= 0 ? '−' : '+' }}{{ Gizi::id(abs($selisih), 1) }} kg (30 hari)</small>@endif
      </p>
      <small class="muted">{{ $goal->berat_target_kg ? 'Target bertahap: '.Gizi::id($goal->berat_target_kg, 1).' kg' : 'Belum ada target berat' }}</small>
    @else
      <p class="muted">Catat berat pertamamu untuk mulai melihat grafik.</p>
    @endif
  </div>
  <div class="card">
    <small class="muted">Rata-rata Kalori Mingguan</small>
    <p class="big">{{ Gizi::id($rataMingguIni) }} kkal</p>
    <small class="muted">Target harian {{ Gizi::id($goal->kalori_target) }} kkal</small>
  </div>
  <div class="card tint">
    <small class="muted">Runtutan Catatan (Streak)</small>
    <p class="big">{{ $streak->streak_saat_ini ?? 0 }} hari <small class="clay">berturut-turut</small></p>
    <small class="muted">Rekor terbaikmu: {{ $streak->streak_terbaik ?? 0 }} hari</small>
  </div>
</section>

<section class="grid-2-1b">
  <div class="card">
    <h3>Grafik Berat Badan</h3>
    <small class="muted">{{ count($beratPoints) }} catatan terakhir</small>
    @include('partials.line', ['points' => $beratPoints, 'step' => 1, 'pad' => 0.5, 'desimal' => 0, 'label' => 'Grafik berat badan'])
  </div>
  <div class="card">
    <h3>Rata-rata Kalori per Minggu</h3>
    <small class="muted">{{ $minggu->count() }} minggu terakhir</small>
    <div class="weeks">
      @forelse ($minggu as $w)
        @php $over = $w->rata > $goal->kalori_target * 1.05; @endphp
        <div class="week">
          <div class="row-between"><span>{{ $w->rentang }}</span><b class="{{ $over ? 'clay' : '' }}">{{ Gizi::id($w->rata) }} kkal</b></div>
          <div class="bar"><i class="{{ $over ? 'clay' : 'green' }}" style="width: {{ min(100, $w->rata / ($goal->kalori_target * 1.1) * 100) }}%"></i></div>
        </div>
      @empty
        <p class="muted">Belum ada catatan mingguan.</p>
      @endforelse
    </div>
  </div>
</section>

<section class="card tint">
  <div class="row-between"><h2>Ringkasan Bulan {{ $bulan->locale('id')->isoFormat('MMMM') }}</h2><small class="muted">{{ $bulan->locale('id')->isoFormat('MMMM Y') }}</small></div>
  <div class="grid-3 inner">
    <div><small class="muted">Hari sesuai target</small><p class="big sm">{{ $sesuai }} dari {{ $jumlahHari }} hari</p><small class="muted">{{ $hari->count() }} hari ada catatan.</small></div>
    <div><small class="muted">Rata-rata protein harian</small><p class="big sm">{{ Gizi::id($rataProtein) }} g / hari</p></div>
    <div><small class="muted">Menu paling sering dicatat</small><p class="big sm">{{ $menu->isEmpty() ? '—' : $menu->implode(', ') }}</p></div>
  </div>
</section>
@endsection