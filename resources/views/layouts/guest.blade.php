<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>@yield('title') · Nutrifit</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600&family=Plus+Jakarta+Sans:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('css/nutrifit.css') }}">
</head>
<body class="guest">
  <header class="guest-top">
    <a class="brand" href="{{ route('login') }}">
      <span class="logo"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2"><path d="M5 19c0-8 5-13 14-14 0 9-5 14-14 14Zm0 0 8-8"/></svg></span>Nutrifit
    </a>
    <a class="plain" href="#">Bantuan</a>
  </header>
  <main class="guest-main">@yield('content')</main>
  <footer class="guest-foot">Nutrifit · Jurnal Kalori &amp; Nutrisi Harian</footer>
  <script>
    document.querySelectorAll('[data-toggle-pass]').forEach(b => b.addEventListener('click', () => {
      const i = document.getElementById(b.dataset.togglePass);
      i.type = i.type === 'password' ? 'text' : 'password';
      b.setAttribute('aria-pressed', i.type === 'text');
    }));
  </script>
</body>
</html>