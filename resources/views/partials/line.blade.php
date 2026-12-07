@use('App\Support\Gizi')
@php
  $W = 560; $H = 210; $pl = 48; $pr = 18; $pt = 14; $pb = 30;
  $vals = collect($points)->pluck('value')->filter(fn ($v) => ! is_null($v))->values();
@endphp
@if ($vals->isEmpty())
  <p class="muted">Belum ada data untuk ditampilkan.</p>
@else
  @php
    $all = $vals->all();
    if (isset($target)) { $all[] = $target; }
    $lo = floor((min($all) - $pad) / $step) * $step;
    $hi = ceil((max($all) + $pad) / $step) * $step;
    if ($hi == $lo) { $hi = $lo + $step; }
    $n = count($points); $iw = $W - $pl - $pr; $ih = $H - $pt - $pb;
    $px = fn ($i) => $pl + ($n > 1 ? $i * $iw / ($n - 1) : $iw / 2);
    $py = fn ($v) => $pt + ($hi - $v) / ($hi - $lo) * $ih;
    $line = [];
    foreach ($points as $i => $p) { if (! is_null($p['value'])) { $line[] = round($px($i), 1) . ',' . round($py($p['value']), 1); } }
    $ticks = [$lo, ($lo + $hi) / 2, $hi];
    $desimal = $desimal ?? 0;
  @endphp
  <svg viewBox="0 0 {{ $W }} {{ $H }}" class="chart" role="img" aria-label="{{ $label }}">
    @foreach ($ticks as $t)
      <line x1="{{ $pl }}" x2="{{ $W - $pr }}" y1="{{ $py($t) }}" y2="{{ $py($t) }}" class="grid"/>
      <text x="{{ $pl - 8 }}" y="{{ $py($t) + 4 }}" text-anchor="end" class="tick">{{ Gizi::id($t, $desimal) }}</text>
    @endforeach
    @isset($target)
      <line x1="{{ $pl }}" x2="{{ $W - $pr }}" y1="{{ $py($target) }}" y2="{{ $py($target) }}" class="target"/>
    @endisset
    <polyline points="{{ implode(' ', $line) }}" class="series"/>
    @foreach ($points as $i => $p)
      @if (! is_null($p['value']))
        <circle cx="{{ $px($i) }}" cy="{{ $py($p['value']) }}" r="4" class="{{ $loop->last ? 'dot last' : 'dot' }}"/>
      @endif
      <text x="{{ $px($i) }}" y="{{ $H - 8 }}" text-anchor="middle" class="tick {{ $loop->last ? 'strong' : '' }}">{{ $p['label'] }}</text>
    @endforeach
  </svg>
@endif