{{-- PWA Spensa Informatika: ikon logo SMP 1 Sumedang, layar penuh. --}}
<link rel="manifest" href="/manifest.webmanifest">
<meta name="theme-color" content="#17663B">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="Spensa Informatika">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<link rel="apple-touch-icon" sizes="192x192" href="/pwa/icon-192.png">
<script>
if ('serviceWorker' in navigator) {
  window.addEventListener('load', function () {
    navigator.serviceWorker.register('/sw.js').catch(function () {});
  });
}
</script>
