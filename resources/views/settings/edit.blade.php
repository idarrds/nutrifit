@extends('layouts.app')
@use('App\Support\Gizi')
@section('title', 'Pengaturan')
@section('content')
<div class="page-head">
  <div>
    <h1>Pengaturan</h1>
    <p class="muted">Atur target harian dan profilmu. Perubahan berlaku mulai hari ini.</p>
  </div>
</div>

<form method="POST" action="{{ route('settings.update') }}" novalidate>
  @csrf

  <section class="card">
    <h2>Target Harian</h2>
    @if ($saran)
      <p class="muted">Perkiraan kebutuhan kalori dari profilmu: <b>{{ Gizi::id($saran) }} kkal/hari</b>.
        <button type="button" class="link clay" id="pakai-saran" data-nilai="{{ $saran }}"><b>Pakai angka ini</b></button><br>
        <small>Ini hanya perkiraan awal. Untuk target penurunan atau penambahan berat badan, konsultasikan dengan ahli gizi.</small></p>
    @else
      <p class="muted"><small>Lengkapi profil di bawah dan catat berat badan untuk melihat perkiraan kebutuhan kalori.</small></p>
    @endif
    <div class="form-grid">
      <label class="field">Kalori (kkal)
        <input type="number" name="kalori_target" id="kalori_target" value="{{ old('kalori_target', $goal->kalori_target) }}" required>
        @error('kalori_target')<span class="err">{{ $message }}</span>@enderror
      </label>
      <label class="field">Berat target (kg)
        <input type="text" inputmode="decimal" name="berat_target_kg" value="{{ old('berat_target_kg', $goal->berat_target_kg) }}" placeholder="mis. 60,0">
        @error('berat_target_kg')<span class="err">{{ $message }}</span>@enderror
      </label>
      <label class="field">Protein (g)
        <input type="number" name="protein_target_g" value="{{ old('protein_target_g', $goal->protein_target_g) }}" required>
        @error('protein_target_g')<span class="err">{{ $message }}</span>@enderror
      </label>
      <label class="field">Karbohidrat (g)
        <input type="number" name="karbo_target_g" value="{{ old('karbo_target_g', $goal->karbo_target_g) }}" required>
        @error('karbo_target_g')<span class="err">{{ $message }}</span>@enderror
      </label>
      <label class="field">Lemak (g)
        <input type="number" name="lemak_target_g" value="{{ old('lemak_target_g', $goal->lemak_target_g) }}" required>
        @error('lemak_target_g')<span class="err">{{ $message }}</span>@enderror
      </label>
    </div>
  </section>

  <section class="card">
    <h2>Profil</h2>
    <div class="form-grid">
      <label class="field">Jenis kelamin
        <select name="jenis_kelamin">
          <option value="">Belum diisi</option>
          <option value="perempuan" @selected(old('jenis_kelamin', $profil->jenis_kelamin ?? '') === 'perempuan')>Perempuan</option>
          <option value="laki_laki" @selected(old('jenis_kelamin', $profil->jenis_kelamin ?? '') === 'laki_laki')>Laki-laki</option>
        </select>
        @error('jenis_kelamin')<span class="err">{{ $message }}</span>@enderror
      </label>
      <label class="field">Tanggal lahir
        <input type="date" name="tanggal_lahir" value="{{ old('tanggal_lahir', $profil->tanggal_lahir ?? '') }}">
        @error('tanggal_lahir')<span class="err">{{ $message }}</span>@enderror
      </label>
      <label class="field">Tinggi badan (cm)
        <input type="text" inputmode="decimal" name="tinggi_cm" value="{{ old('tinggi_cm', $profil->tinggi_cm ?? '') }}" placeholder="mis. 160">
        @error('tinggi_cm')<span class="err">{{ $message }}</span>@enderror
      </label>
      <label class="field">Tingkat aktivitas
        <select name="tingkat_aktivitas">
          <option value="">Belum diisi</option>
          @foreach (['rendah' => 'Rendah (jarang olahraga)', 'ringan' => 'Ringan (1–3 hari/minggu)', 'sedang' => 'Sedang (3–5 hari/minggu)', 'tinggi' => 'Tinggi (6–7 hari/minggu)'] as $v => $l)
            <option value="{{ $v }}" @selected(old('tingkat_aktivitas', $profil->tingkat_aktivitas ?? '') === $v)>{{ $l }}</option>
          @endforeach
        </select>
        @error('tingkat_aktivitas')<span class="err">{{ $message }}</span>@enderror
      </label>
    </div>
  </section>

  <div class="right"><button class="btn btn-primary">Simpan Pengaturan</button></div>
</form>
@endsection

@push('scripts')
<script>
  const b = document.getElementById('pakai-saran');
  if (b) b.addEventListener('click', () => { document.getElementById('kalori_target').value = b.dataset.nilai; });
</script>
@endpush