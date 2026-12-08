@extends('layouts.app')
@use('App\Support\Gizi')
@use('Carbon\Carbon')
@section('title', 'Paket & Harga')
@section('content')
<div class="page-head">
  <div>
    <h1>Pilih Paket yang Sesuai Ritmemu</h1>
    <p class="muted">Catat makanan harian tetap gratis selamanya. Upgrade ke Premium kapan saja jika kamu ingin pendampingan langsung dari coach gizi.</p>
  </div>
</div>

@if ($aktif && $langganan)
  <div class="card tint row-between">
    <span><b>{{ $langganan->nama_paket }}</b> aktif sampai {{ Carbon::parse($aktif->berakhir_pada)->locale('id')->isoFormat('D MMMM Y') }}.
      {{ $langganan->auto_perpanjang ? '' : 'Perpanjangan otomatis sudah dihentikan.' }}</span>
    @if ($langganan->auto_perpanjang)
      <form method="POST" action="{{ route('subscription.cancel') }}">@csrf<button class="link"><u>Hentikan perpanjangan otomatis</u></button></form>
    @endif
  </div>
@endif

@foreach (['paket', 'metode', 'bank'] as $f)
  @error($f)<div class="flash err-box">{{ $message }}</div>@enderror
@endforeach

<form method="POST" action="{{ route('plans.checkout') }}">
  @csrf
  <section class="grid-2">
    @foreach ($plans as $p)
      @php
        $bulanan = $p->durasi_hari <= 31;
        $perBulan = $bulanan ? null : round($p->harga / max(1, round($p->durasi_hari / 30)) / 100) * 100;
      @endphp
      <label class="opt-wrap">
        <input type="radio" name="paket" value="{{ $p->kode }}" data-harga="{{ $p->harga }}" @checked((old('paket') ?? 'tahunan') === $p->kode) @disabled($aktif)>
        <div class="opt plan">
          <div class="row-between"><h2>{{ $p->nama }}</h2>@if ($p->label)<span class="badge">{{ $p->label }}</span>@endif</div>
          <div class="price">{{ Gizi::rupiah($p->harga) }} <small>/ {{ $bulanan ? 'bulan' : 'tahun' }}{{ $perBulan ? ' ('.Gizi::rupiah($perBulan).'/bln)' : '' }}</small></div>
          <p class="muted">{{ $p->deskripsi }}</p>
          <ul>@foreach ($fitur[$p->id] ?? [] as $f)<li>{{ $f->teks }}</li>@endforeach</ul>
        </div>
      </label>
    @endforeach
  </section>

  <section class="card" style="margin-top:18px">
    <div class="row-between">
      <div><h2>Metode Pembayaran</h2><small class="muted">Pilih cara bayar yang paling praktis untukmu.</small></div>
      <small class="muted">Bisa dibatalkan kapan saja</small>
    </div>
    <div class="methods-pay">
      @foreach ($metode as $m)
        <label class="opt-wrap">
          <input type="radio" name="metode" value="{{ $m->kode }}" data-nama="{{ $m->nama }}" @checked((old('metode') ?? 'qris') === $m->kode) @disabled($aktif)>
          <div class="opt"><b>{{ $m->nama }}</b><br><small class="muted">{{ $m->deskripsi }}</small></div>
        </label>
      @endforeach
    </div>
    <label class="field" id="bank-box" hidden>Bank untuk Virtual Account
      <select name="bank">
        <option value="">Pilih bank</option>
        @foreach (['BCA', 'MANDIRI', 'BNI'] as $b)<option value="{{ $b }}" @selected(old('bank') === $b)>{{ $b }}</option>@endforeach
      </select>
    </label>
    <div class="checkout-foot">
      <div><small class="muted">Total pembayaran</small><b id="total">—</b></div>
      <button class="btn btn-primary" @disabled($aktif)>Lanjutkan Pembayaran</button>
    </div>
  </section>
</form>
@endsection

@push('scripts')
<script>
  const rp = n => 'Rp ' + new Intl.NumberFormat('id-ID').format(n);
  function hitung() {
    const p = document.querySelector('input[name=paket]:checked');
    const m = document.querySelector('input[name=metode]:checked');
    document.getElementById('total').textContent = p ? rp(p.dataset.harga) + (m ? ` (${m.dataset.nama})` : '') : '—';
    document.getElementById('bank-box').hidden = !(m && m.value === 'transfer_bank');
  }
  document.querySelectorAll('input[name=paket], input[name=metode]').forEach(i => i.addEventListener('change', hitung));
  hitung();
</script>
@endpush