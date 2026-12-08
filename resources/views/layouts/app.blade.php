<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>@yield('title', 'Nutrifit') · Nutrifit</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600&family=Plus+Jakarta+Sans:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('css/nutrifit.css') }}">
</head>
<body>
@use('App\Support\Gizi')
<div class="shell">
  <aside class="side">
    <a class="brand" href="{{ route('dashboard') }}">
      <span class="logo"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2"><path d="M5 19c0-8 5-13 14-14 0 9-5 14-14 14Zm0 0 8-8"/></svg></span>Nutrifit
    </a>
    <nav>
      <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'on' : '' }}">Beranda</a>
      <a href="{{ route('meals.create') }}" class="{{ request()->routeIs('meals.*') ? 'on' : '' }}">Catat</a>
      <a href="{{ route('progress') }}" class="{{ request()->routeIs('progress*') ? 'on' : '' }}">Progres</a>
      <a href="{{ route('coach') }}" class="{{ request()->routeIs('coach*', 'chat*', 'plans*', 'plan.*', 'payments*') ? 'on' : '' }}">Coach <span class="pill">Premium</span></a>
      <a href="{{ route('settings') }}" class="{{ request()->routeIs('settings*') ? 'on' : '' }}">Pengaturan</a>
    </nav>
    <div class="side-foot">
      <small>Target harian</small>
      <strong>{{ Gizi::id($sideGoal->kalori_target ?? 1850) }} kkal</strong>
      <small>Konsistensi {{ $sideStreak ?? 0 }} hari</small>
    </div>
  </aside>

  <div class="main">
    <header class="top">
      <form action="{{ route('meals.create') }}" method="GET" class="search">
        <input type="search" name="q" placeholder="Cari nasi goreng, soto ayam, atau coach..." aria-label="Cari makanan">
      </form>
      <div class="who">
        <a href="{{ route('notifications') }}" class="bell" aria-label="Notifikasi{{ ($notifBelum ?? 0) > 0 ? ', '.$notifBelum.' belum dibaca' : '' }}">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/></svg>
          @if (($notifBelum ?? 0) > 0)<i>{{ $notifBelum > 9 ? '9+' : $notifBelum }}</i>@endif
        </a>
        <span>{{ Auth::user()->nama_lengkap }}</span>
        <form method="POST" action="{{ route('logout') }}">@csrf<button class="link">Keluar</button></form>
      </div>
    </header>
    <main class="content @yield('main_class')">
      @if (session('ok'))<div class="flash" role="status">{{ session('ok') }}</div>@endif
      @yield('content')
    </main>
  </div>
</div>
<script>
  // Form dengan data-konfirmasi meminta persetujuan dulu sebelum dikirim
  document.addEventListener('submit', e => {
    const m = e.target.dataset.konfirmasi;
    if (m && !confirm(m)) e.preventDefault();
  });
</script>
@stack('scripts')
</body>
</html>