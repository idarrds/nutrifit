@extends('layouts.app')
@use('App\Support\Gizi')
@section('title', 'Pendampingan')
@section('content')
<div class="page-head">
  <div>
    <h1>Pendampingan: {{ $c->nama_pengguna }}</h1>
    <p class="muted">Susun rencana makan dan tulis review mingguan.</p>
  </div>
  <a class="btn btn-soft" href="{{ route('chat.show', $c->id) }}">Kembali ke Chat</a>
</div>

<div class="week-nav">
  <a class="btn btn-soft" href="{{ route('coach.pendampingan', ['id' => $c->id, 'minggu' => $minggu->copy()->subWeek()->toDateString()]) }}">‹ Minggu lalu</a>
  <b>{{ $minggu->copy()->locale('id')->isoFormat('D MMM') }} – {{ $akhir->copy()->locale('id')->isoFormat('D MMM Y') }}</b>
  <a class="btn btn-soft" href="{{ route('coach.pendampingan', ['id' => $c->id, 'minggu' => $minggu->copy()->addWeek()->toDateString()]) }}">Minggu depan ›</a>
</div>

<section class="card tint">
  <h3>Catatan makan pekan ini</h3>
  @if ($ringkas)
    <p>{{ $ringkas['hari'] }} hari tercatat · rata-rata <b>{{ Gizi::id($ringkas['kalori']) }} kkal</b> (target {{ Gizi::id($ringkas['goal']->kalori_target) }}) · protein <b>{{ Gizi::id($ringkas['protein']) }} g</b> per hari</p>
  @else
    <p class="muted">Pengguna tidak membagikan catatan makannya.</p>
  @endif
</section>

<form method="POST" action="{{ route('coach.rencana', $c->id) }}" class="plan-form" novalidate>
  @csrf
  <input type="hidden" name="minggu" value="{{ $minggu->toDateString() }}">
  <section class="card">
    <h2>Rencana Makan Mingguan</h2>
    <div class="form-grid">
      <label class="field">Judul
        <input name="judul" value="{{ old('judul', $plan->judul ?? '') }}" maxlength="160" placeholder="Minggu 1 - Defisit Lembut" required>
        @error('judul')<span class="err">{{ $message }}</span>@enderror
      </label>
      <label class="field">Catatan untuk pengguna (opsional)
        <input name="catatan" value="{{ old('catatan', $plan->catatan ?? '') }}" maxlength="500">
        @error('catatan')<span class="err">{{ $message }}</span>@enderror
      </label>
    </div>
    @if ($errors->has('menu.*'))<span class="err">Satu isian menu terlalu panjang. Maksimal 300 karakter.</span>@endif
    <div class="table-wrap">
      <table class="plan-table">
        <thead><tr><th>Hari</th>@foreach (Gizi::WAKTU as $l)<th>{{ $l }}</th>@endforeach</tr></thead>
        <tbody>
          @foreach (Gizi::HARI as $h => $nama)
            <tr>
              <th scope="row">{{ $nama }}</th>
              @foreach (Gizi::WAKTU as $k => $l)
                <td><input name="menu[{{ $h }}][{{ $k }}]" value="{{ old("menu.$h.$k", $menu[$h][$k] ?? '') }}" maxlength="300" aria-label="{{ $nama }}, {{ $l }}"></td>
              @endforeach
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    <div class="right"><button class="btn btn-primary">Simpan Rencana</button></div>
  </section>
</form>

<form method="POST" action="{{ route('coach.review', $c->id) }}" novalidate>
  @csrf
  <input type="hidden" name="minggu" value="{{ $minggu->toDateString() }}">
  <section class="card">
    <h2>Review Mingguan</h2>
    <label class="field">Isi review
      <textarea name="ringkasan" maxlength="3000" required>{{ old('ringkasan', $review->ringkasan ?? '') }}</textarea>
      @error('ringkasan')<span class="err">{{ $message }}</span>@enderror
    </label>
    <div class="right"><button class="btn btn-primary">{{ $review ? 'Perbarui Review' : 'Kirim Review' }}</button></div>
  </section>
</form>
@endsection