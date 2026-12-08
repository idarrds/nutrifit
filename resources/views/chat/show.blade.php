@extends('layouts.app')
@use('App\Support\Gizi')
@use('Carbon\Carbon')
@use('Illuminate\Support\Str')
@section('title', 'Chat')
@section('main_class', 'wide')
@section('content')
@php
  $uid = Auth::id();
  $terakhirId = $pesan->max('id') ?? 0;
  $ini = fn ($nama) => mb_strtoupper(mb_substr(preg_replace('/^(dr\.|ns\.)\s*/i', '', $nama), 0, 1));
@endphp

<div class="chat">
  {{-- Daftar percakapan --}}
  <aside class="card chat-list">
    <div class="row-between"><h3>Percakapan</h3><small class="muted">{{ $daftar->count() }} aktif</small></div>
    @foreach ($daftar as $d)
      @php $t = $d->last_message_at ? Carbon::parse($d->last_message_at) : null; @endphp
      <a href="{{ route('chat.show', $d->id) }}" class="conv {{ (int) $d->id === (int) $c->id ? 'on' : '' }}">
        <span class="avatar">{{ $ini($d->nama) }}</span>
        <span class="conv-body">
          <b>{{ $d->nama }}</b>
          <small class="muted">{{ $d->tipe_terakhir === 'suara' ? 'Pesan suara' : (($d->tipe_terakhir === 'gambar' && ! $d->pesan_terakhir) ? 'Foto' : Str::limit($d->pesan_terakhir ?? '', 38)) }}</small>
        </span>
        <small class="muted">{{ $t ? ($t->isToday() ? $t->format('H.i') : ($t->isYesterday() ? 'Kemarin' : $t->locale('id')->isoFormat('D MMM'))) : '' }}</small>
      </a>
    @endforeach
  </aside>

  {{-- Percakapan --}}
  <section class="card chat-main">
    <header class="chat-head">
      <span class="avatar">{{ $ini($lawan) }}</span>
      <div>
        <b>{{ $lawan }}</b><br>
        <small class="good">{{ $sebagaiCoach ? 'Pengguna' : (($c->is_online ? 'Aktif · ' : '') . $c->spesialisasi) }}</small>
      </div>
      @unless ($sebagaiCoach)
        <details class="call">
          <summary class="btn btn-soft">Jadwalkan Call</summary>
          <form method="POST" action="{{ route('chat.call', $c->id) }}">
            @csrf
            <label class="field">Tanggal dan jam
              <input type="datetime-local" name="jadwal" required>
            </label>
            <small class="muted">Sesi 30 menit · kuota 2 sesi per bulan</small>
            <button class="btn btn-primary btn-block">Simpan Jadwal</button>
          </form>
        </details>
      @endunless
            @if ($sebagaiCoach)
        <a class="btn btn-soft ml-auto" href="{{ route('coach.pendampingan', $c->id) }}">Rencana &amp; Review</a>
      @endif
    </header>

    @error('jadwal')<div class="flash err-box">{{ $message }}</div>@enderror
    @if ($call)
      <div class="call-note">Call berikutnya: {{ Carbon::parse($call->jadwal_mulai)->locale('id')->isoFormat('dddd, D MMMM [pukul] HH.mm') }} WIB</div>
    @endif

    <div class="thread" id="thread">
      @php $prev = null; @endphp
      @forelse ($pesan as $m)
        @php
          $t = Carbon::parse($m->created_at);
          $mine = (int) $m->pengirim_id === (int) $uid;
          $dur = (int) $m->durasi_detik;
        @endphp
        @if ($t->toDateString() !== $prev)
          <div class="day"><span>{{ $t->isToday() ? 'Hari ini, ' : '' }}{{ $t->locale('id')->isoFormat('D MMMM') }}</span></div>
          @php $prev = $t->toDateString(); @endphp
        @endif
        <div class="msg {{ $mine ? 'mine' : 'theirs' }}">
          <div class="bubble">
            @if ($m->tipe === 'gambar')
              @if ($m->media_url)<img src="{{ $m->media_url }}" alt="Foto makanan">@else<div class="img-ph">Foto makanan</div>@endif
            @endif
            @if ($m->tipe === 'suara')
              <div class="voice"><button type="button" disabled aria-label="Putar pesan suara">▶</button><span class="wave"></span><span>{{ intdiv($dur, 60) }}:{{ str_pad($dur % 60, 2, '0', STR_PAD_LEFT) }}</span></div>
            @endif
            @if ($m->isi)<p>{!! nl2br(e($m->isi)) !!}</p>@endif
          </div>
          <small class="muted">{{ $t->format('H.i') }}{{ $m->tipe === 'suara' ? ' · Pesan suara' : '' }}</small>
        </div>
      @empty
        <p class="muted center">Belum ada pesan. Mulai percakapan dengan menyapa {{ $lawan }}.</p>
      @endforelse
    </div>

    <form method="POST" action="{{ route('chat.kirim', $c->id) }}" class="composer">
      @csrf
      <button type="button" class="btn-icon" disabled title="Segera hadir" aria-label="Lampirkan file (segera hadir)">📎</button>
      <button type="button" class="btn-icon" disabled title="Segera hadir" aria-label="Pesan suara (segera hadir)">🎙</button>
      <input name="isi" id="isi" placeholder="Tulis pesan untuk {{ $lawan }}..." autocomplete="off" maxlength="2000" required>
      <button class="btn btn-primary">Kirim</button>
    </form>
    @error('isi')<span class="err pad">{{ $message }}</span>@enderror
  </section>

  {{-- Catatan makan yang dibagikan --}}
  <aside class="card tint chat-side">
    <small class="muted">Dibagikan dengan Coach</small>
    <h3>Catatan Makan Hari Ini</h3>
    <small class="muted">{{ Carbon::parse($tanggal)->locale('id')->isoFormat('dddd, D MMMM Y') }}</small>

    @if ($panel)
      @php $s = $panel['sum']; $g = $panel['goal']; $kal = (float) ($s->total_kalori ?? 0); @endphp
      <div class="mini">
        <div class="row-between"><small class="muted">Total Kalori</small><b>{{ Gizi::id($kal) }} / {{ Gizi::id($g->kalori_target) }} kkal</b></div>
        <div class="bar"><i class="green" style="width: {{ $g->kalori_target ? min(100, $kal / $g->kalori_target * 100) : 0 }}%"></i></div>
        <div class="chips-m">
          <div>Protein<br><b>{{ Gizi::id($s->total_protein_g ?? 0) }}/{{ Gizi::id($g->protein_target_g) }}g</b></div>
          <div>Karbo<br><b>{{ Gizi::id($s->total_karbo_g ?? 0) }}/{{ Gizi::id($g->karbo_target_g) }}g</b></div>
          <div>Lemak<br><b>{{ Gizi::id($s->total_lemak_g ?? 0) }}/{{ Gizi::id($g->lemak_target_g) }}g</b></div>
        </div>
      </div>
      @foreach (Gizi::WAKTU as $kode => $label)
        @php $e = $panel['entries'][$kode] ?? null; $b = $e ? ($panel['items'][$e->id] ?? collect()) : collect(); @endphp
        @if ($b->isNotEmpty())
          <div class="mini row-between">
            <div><b>{{ $label }}</b><br><small class="muted">{{ $b->pluck('nama_item')->implode(', ') }}</small></div>
            <b class="kcal">{{ Gizi::id($b->sum('kalori')) }} kkal</b>
          </div>
        @endif
      @endforeach
      @if (! $s)<p class="muted"><small>Belum ada catatan makan di tanggal ini.</small></p>@endif
    @else
      <p class="muted">{{ $sebagaiCoach ? 'Pengguna tidak membagikan catatan makannya.' : 'Kamu tidak membagikan catatan makan ke coach.' }}</p>
    @endif

    @unless ($sebagaiCoach)
      <form method="POST" action="{{ route('chat.bagikan', $c->id) }}" class="share-toggle">
        @csrf
        <input type="hidden" name="bagikan" value="{{ $c->bagikan_catatan ? 0 : 1 }}">
        <button class="link">{{ $c->bagikan_catatan ? 'Berhenti membagikan catatan' : 'Bagikan catatan makan' }}</button>
      </form>
    @endunless
  </aside>
</div>
@endsection

@push('scripts')
<script>
  const th = document.getElementById('thread');
  th.scrollTop = th.scrollHeight;
  // Periksa pesan baru tiap 6 detik; muat ulang hanya bila kolom pesan sedang kosong.
  setInterval(async () => {
    if (document.hidden || document.getElementById('isi').value) return;
    try {
      const r = await (await fetch(`{{ route('chat.baru', $c->id) }}?setelah={{ $terakhirId }}`, {headers: {Accept: 'application/json'}})).json();
      if (r.baru > 0) location.reload();
    } catch (e) {}
  }, 6000);
</script>
@endpush