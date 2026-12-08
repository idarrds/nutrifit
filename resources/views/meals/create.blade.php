@extends('layouts.app')
@use('App\Support\Gizi')
@section('title', 'Catat Makanan')
@section('content')
<form id="form" method="POST" action="{{ route('meals.store') }}">
  @csrf
  <input type="hidden" name="tanggal" value="{{ $tanggal }}">
  <input type="hidden" name="metode" id="metode" value="manual">
  <div class="page-head">
    <div>
      <h1>Catat Makanan</h1>
      <p class="muted">Pilih cara mencatat yang paling nyaman untukmu hari ini.</p>
    </div>
    <label class="inline">Waktu makan:
      <select name="waktu_makan">
        @foreach (Gizi::WAKTU as $k => $l)<option value="{{ $k }}" @selected($k === $waktu)>{{ $l }}</option>@endforeach
      </select>
    </label>
  </div>
  @error('items')<div class="flash err-box">{{ $message }}</div>@enderror

  <input id="cari" class="big-search" type="search" value="{{ $q }}" placeholder="Cari makanan Indonesia (nasi goreng, soto ayam, tempe goreng, gado-gado...)" autocomplete="off">

  <div class="methods">
    <button type="button" class="method on" id="m-manual"><b>Ketik Manual</b><small>Daftar menu lokal</small></button>
    <button type="button" class="method" id="m-foto" aria-expanded="false" aria-controls="foto-panel"><b>Foto Makanan</b><small>Potret piring</small></button>
    <div class="method off" title="Segera hadir"><b>Scan Barcode</b><small>Segera hadir</small></div>
  </div>

  <section class="card foto-panel" id="foto-panel" hidden>
    <div class="row-between"><h3>Foto Piringmu</h3><small class="muted">Foto tidak disimpan</small></div>
    <input type="file" id="foto" class="file" accept="image/*" aria-label="Pilih foto makanan">
    <img id="preview" class="preview" alt="Pratinjau foto makanan" hidden>
    <p id="status" class="muted" role="status"></p>
    <div><button type="button" id="kenali" class="btn btn-primary" disabled>Kenali Makanan</button></div>
    <p class="muted"><small>Hasilnya perkiraan dari foto. Periksa nama dan porsi, lalu ubah bila kurang pas.</small></p>
  </section>

  <section class="grid-2">
    <div class="card">
      <h3>Hasil Pencarian</h3>
      <ul id="hasil" class="results"><li class="muted">Ketik minimal 2 huruf untuk mencari makanan.</li></ul>
    </div>
    <div class="card">
      <div class="row-between"><div><h3>Makanan yang Dicatat</h3><small class="muted">Porsi bisa disesuaikan langsung</small></div><b id="total" class="kcal">0 kkal</b></div>
      <div id="daftar"><p class="muted empty">Belum ada makanan dipilih.</p></div>
      <div id="hidden"></div>
      <div class="right"><button id="simpan" class="btn btn-primary" disabled>Simpan</button></div>
    </div>
  </section>

  <h2 class="section-head">Sering Dicatat Minggu Ini</h2>
  <section class="grid-2 compact">
    @foreach ($frequent as $f)
      <div class="card quick">
        <div><b>{{ $f->nama }}</b><br><small class="muted">{{ rtrim(rtrim(number_format($f->jumlah_default, 2, ',', ''), '0'), ',') }} {{ $f->satuan }} · {{ Gizi::id($f->jumlah_default * $f->kalori) }} kkal</small></div>
        <button type="button" class="btn-icon" data-food="{{ json_encode($f) }}" aria-label="Tambah {{ $f->nama }}">+</button>
      </div>
    @endforeach
  </section>
</form>

<details class="card new-food" @if ($errors->hasAny(['nama', 'satuan', 'kalori', 'protein_g', 'karbo_g', 'lemak_g', 'berat_gram'])) open @endif>
  <summary><b>Makanan tidak ada di daftar? Tambahkan sendiri</b></summary>
  <form method="POST" action="{{ route('meals.food') }}" novalidate>
    @csrf
    <input type="hidden" name="waktu" value="{{ $waktu }}">
    <input type="hidden" name="tanggal" value="{{ $tanggal }}">
    <div class="form-grid">
      <label class="field">Nama makanan
        <input name="nama" value="{{ old('nama') }}" maxlength="160" required>
        @error('nama')<span class="err">{{ $message }}</span>@enderror
      </label>
      <label class="field">Satuan porsi
        <select name="satuan">
          @foreach (['porsi', 'piring', 'mangkuk', 'butir', 'potong', 'buah', 'gelas', 'bungkus', 'sendok makan'] as $s)
            <option value="{{ $s }}" @selected(old('satuan', 'porsi') === $s)>{{ $s }}</option>
          @endforeach
        </select>
        @error('satuan')<span class="err">{{ $message }}</span>@enderror
      </label>
      <label class="field">Kalori per satuan (kkal)
        <input name="kalori" inputmode="decimal" value="{{ old('kalori') }}" required>
        @error('kalori')<span class="err">{{ $message }}</span>@enderror
      </label>
      <label class="field">Berat per satuan (gram, opsional)
        <input name="berat_gram" inputmode="decimal" value="{{ old('berat_gram') }}">
        @error('berat_gram')<span class="err">{{ $message }}</span>@enderror
      </label>
      <label class="field">Protein (g)
        <input name="protein_g" inputmode="decimal" value="{{ old('protein_g') }}">
        @error('protein_g')<span class="err">{{ $message }}</span>@enderror
      </label>
      <label class="field">Karbohidrat (g)
        <input name="karbo_g" inputmode="decimal" value="{{ old('karbo_g') }}">
        @error('karbo_g')<span class="err">{{ $message }}</span>@enderror
      </label>
      <label class="field">Lemak (g)
        <input name="lemak_g" inputmode="decimal" value="{{ old('lemak_g') }}">
        @error('lemak_g')<span class="err">{{ $message }}</span>@enderror
      </label>
    </div>
    <p class="muted"><small>Isi nilai gizi untuk 1 satuan porsi. Makanan ini hanya terlihat olehmu.</small></p>
    <button class="btn btn-primary">Simpan Makanan</button>
  </form>
</details>
@endsection

@push('scripts')
<script>
(() => {
  const items = [];
  const $ = s => document.querySelector(s);
  const fmt = (n, d = 0) => new Intl.NumberFormat('id-ID', {maximumFractionDigits: d}).format(n);
  const el = (tag, cls, text) => { const e = document.createElement(tag); if (cls) e.className = cls; if (text !== undefined) e.textContent = text; return e; };

  function add(f, jumlah = null, src = 'manual', yakin = null) {
    const ada = items.find(i => i.f.id === f.id);
    if (ada) { ada.n += 1; }
    else items.push({f, n: jumlah ?? Number(f.jumlah_default), src, yakin});
    render();
  }

  function render() {
    const box = $('#daftar'); box.replaceChildren();
    let total = 0;
    if (!items.length) box.append(el('p', 'muted empty', 'Belum ada makanan dipilih.'));
    items.forEach((it, idx) => {
      const k = it.n * it.f.kalori; total += k;
      const row = el('div', 'item');
      const info = el('div');
      info.append(el('b', '', it.f.nama));
      info.append(el('small', 'muted', `${fmt(it.n * (it.f.berat_gram || 0))} g · K ${fmt(it.n * it.f.karbo_g, 1)}g · P ${fmt(it.n * it.f.protein_g, 1)}g · L ${fmt(it.n * it.f.lemak_g, 1)}g`));
      if (it.src === 'foto') info.append(el('small', 'est', 'Perkiraan dari foto' + (it.yakin === 'rendah' ? ' · kurang yakin, periksa lagi' : '')));
      const stepper = el('div', 'stepper');
      const minus = el('button', '', '−'); minus.type = 'button';
      minus.onclick = () => { it.n = Math.max(0.5, it.n - 0.5); render(); };
      const plus = el('button', '', '+'); plus.type = 'button';
      plus.onclick = () => { it.n = Math.min(50, it.n + 0.5); render(); };
      stepper.append(minus, el('span', '', `${fmt(it.n, 2)} ${it.f.satuan}`), plus);
      const del = el('button', 'link', 'Hapus'); del.type = 'button';
      del.onclick = () => { items.splice(idx, 1); render(); };
      row.append(info, stepper, el('b', 'kcal', `${fmt(k)} kkal`), del);
      box.append(row);
    });
    $('#total').textContent = `${fmt(total)} kkal`;
    $('#simpan').disabled = !items.length;
  }

  // ---- pencarian manual ----
  let timer;
  async function cari() {
    const q = $('#cari').value.trim(); const ul = $('#hasil'); ul.replaceChildren();
    if (q.length < 2) { ul.append(el('li', 'muted', 'Ketik minimal 2 huruf untuk mencari makanan.')); return; }
    const res = await (await fetch(`{{ route('meals.search') }}?q=${encodeURIComponent(q)}`, {headers: {Accept: 'application/json'}})).json();
    if (!res.length) { ul.append(el('li', 'muted', `Tidak ada hasil untuk "${q}". Coba kata kunci lain.`)); return; }
    res.forEach(f => {
      const li = el('li'); const b = el('button', 'result'); b.type = 'button';
      b.append(el('b', '', f.nama), el('small', 'muted', ` ${fmt(f.kalori)} kkal / ${f.satuan}`));
      b.onclick = () => add(f); li.append(b); ul.append(li);
    });
  }
  $('#cari').addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(cari, 250); });
  $('#cari').addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); cari(); } });
  document.querySelectorAll('[data-food]').forEach(b => b.addEventListener('click', () => add(JSON.parse(b.dataset.food), null, 'cepat')));

  // ---- foto makanan ----
  const panel = $('#foto-panel'), statusEl = $('#status'), preview = $('#preview'), kenali = $('#kenali');
  let fotoBlob = null;

  function tampilFoto(buka) {
    panel.hidden = !buka;
    $('#m-foto').classList.toggle('on', buka);
    $('#m-manual').classList.toggle('on', !buka);
    $('#m-foto').setAttribute('aria-expanded', String(buka));
  }
  $('#m-foto').addEventListener('click', () => tampilFoto(panel.hidden));
  $('#m-manual').addEventListener('click', () => { tampilFoto(false); $('#cari').focus(); });

  // Kecilkan foto di browser: maksimal 1280 px, JPEG
  async function kecilkan(file) {
    const bmp = await createImageBitmap(file);
    const s = Math.min(1, 1280 / Math.max(bmp.width, bmp.height));
    const c = document.createElement('canvas');
    c.width = Math.round(bmp.width * s); c.height = Math.round(bmp.height * s);
    c.getContext('2d').drawImage(bmp, 0, 0, c.width, c.height);
    return new Promise((ok, gagal) => c.toBlob(b => b ? ok(b) : gagal(new Error('toBlob')), 'image/jpeg', 0.82));
  }

  $('#foto').addEventListener('change', async e => {
    const file = e.target.files[0];
    fotoBlob = null; kenali.disabled = true; preview.hidden = true; statusEl.textContent = '';
    if (!file) return;
    if (!file.type.startsWith('image/')) { statusEl.textContent = 'Pilih berkas gambar (JPG, PNG, atau WebP).'; return; }
    try {
      fotoBlob = await kecilkan(file);
      preview.src = URL.createObjectURL(fotoBlob); preview.hidden = false; kenali.disabled = false;
    } catch (err) {
      statusEl.textContent = 'Foto tidak bisa dibaca. Coba foto lain.';
    }
  });

  kenali.addEventListener('click', async () => {
    if (!fotoBlob) return;
    kenali.disabled = true; statusEl.textContent = 'Membaca foto… biasanya beberapa detik.';
    const fd = new FormData(); fd.append('foto', fotoBlob, 'piring.jpg');
    try {
      const res = await fetch(@json(route('meals.photo')), {
        method: 'POST', body: fd,
        headers: {'X-CSRF-TOKEN': @json(csrf_token()), Accept: 'application/json'},
      });
      const data = await res.json().catch(() => ({}));
      if (!res.ok) {
        statusEl.textContent = data.pesan || (data.errors && data.errors.foto && data.errors.foto[0]) || 'Foto belum bisa dibaca. Coba lagi, atau catat manual.';
        return;
      }
      if (!data.items.length) {
        statusEl.textContent = 'Tidak ada makanan yang dikenali. Coba foto yang lebih dekat dan terang, atau cari manual.';
        return;
      }
      data.items.forEach(i => add(i.food, Number(i.jumlah), 'foto', i.keyakinan));
      statusEl.textContent = `${data.items.length} makanan dikenali. Periksa porsinya sebelum menyimpan.`;
    } catch (err) {
      statusEl.textContent = 'Koneksi terputus. Periksa internetmu lalu coba lagi.';
    } finally {
      kenali.disabled = false;
    }
  });

  // ---- kirim formulir ----
  $('#form').addEventListener('submit', () => {
    const h = $('#hidden'); h.replaceChildren();
    $('#metode').value = items.some(i => i.src === 'foto') ? 'foto' : 'manual';
    items.forEach((it, i) => {
      [['food_id', it.f.id], ['jumlah', it.n], ['sumber', it.src]].forEach(([k, v]) => {
        const inp = document.createElement('input'); inp.type = 'hidden'; inp.name = `items[${i}][${k}]`; inp.value = v; h.append(inp);
      });
    });
  });
  if ($('#cari').value.trim()) cari();
})();
</script>
@endpush