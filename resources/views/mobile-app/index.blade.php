<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
  <meta name="apple-mobile-web-app-title" content="Apni Factory">
  <meta name="theme-color" content="#C81E1E">
  <title>Apni Factory — iOS & Mobile Web App</title>

  <link rel="manifest" href="{{ url('/app/manifest.json') }}">
  <link rel="apple-touch-icon" sizes="192x192" href="{{ asset('mobile-app/icon-192.png') }}">
  <link rel="apple-touch-icon" sizes="512x512" href="{{ asset('apple-touch-icon.png') }}">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('mobile-app/app.css') }}?v={{ filemtime(public_path('mobile-app/app.css')) ?: time() }}">
</head>
<body>
  <div class="af-shell">
    <div id="af-ios-install" class="af-install-banner hidden"></div>
    <main id="af-main" class="af-main"></main>
    <nav id="af-tabbar" class="af-tabbar hidden"></nav>
  </div>

  <div id="af-sheet-backdrop" class="af-backdrop hidden">
    <div id="af-sheet" class="af-sheet"></div>
  </div>

  <div id="af-modal-backdrop" class="af-modal-backdrop hidden">
    <div id="af-modal" class="af-modal"></div>
  </div>

  <div id="af-toast" class="af-toast hidden"></div>

  <form id="af-payu-form" method="POST" action="" class="hidden"></form>

  <script>
    window.AF_BOOT = {
      baseUrl: @json(url('/')),
      apiBase: @json(url('/api')),
      storageBase: @json(url('/storage')),
      payuSuccessUrl: @json(url('/app/payu/success')),
      payuFailureUrl: @json(url('/app/payu/failure')),
      logoUrl: @json(asset('img/Apni-Factory-3.png')),
      iconUrl: @json(asset('mobile-app/icon-192.png')),
    };
  </script>
  <script src="{{ asset('mobile-app/api.js') }}?v={{ filemtime(public_path('mobile-app/api.js')) ?: time() }}"></script>
  <script src="{{ asset('mobile-app/views.js') }}?v={{ filemtime(public_path('mobile-app/views.js')) ?: time() }}"></script>
  <script src="{{ asset('mobile-app/views-account.js') }}?v={{ filemtime(public_path('mobile-app/views-account.js')) ?: time() }}"></script>
  <script>
    if ('serviceWorker' in navigator) {
      window.addEventListener('load', () => {
        navigator.serviceWorker.register('{{ url('/app/sw.js') }}').catch(() => {});
      });
    }
    window.addEventListener('DOMContentLoaded', () => {
      if (window.AFApp && typeof window.AFApp.init === 'function') {
        window.AFApp.init();
      }
    });
  </script>
</body>
</html>
