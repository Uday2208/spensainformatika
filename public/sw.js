/* Spensa Informatika PWA.
   Cache HANYA ikon, manifest, dan halaman offline.
   Halaman login dan data (ujian, nilai, presensi) tidak pernah di-cache:
   selalu diambil segar dari server. */
const CACHE = 'spensa-pwa-v3';
const ASET_DASAR = [
  '/manifest.webmanifest',
  '/pwa/icon-192.png',
  '/pwa/icon-512.png',
  '/pwa/offline',
  '/css/statis.css',
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE).then((cache) => cache.addAll(ASET_DASAR)).then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys()
      .then((keys) => Promise.all(keys.filter((k) => k !== CACHE).map((k) => caches.delete(k))))
      .then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', (event) => {
  const { request } = event;
  if (request.method !== 'GET') return;

  const url = new URL(request.url);
  if (url.origin !== self.location.origin) return;

  // Aset build ber-hash (JS/CSS/font) tidak pernah berubah isinya:
  // cache-first agar klik berikutnya seketika (audit Ajeng 6).
  const asetBuild = url.pathname.startsWith('/build/assets/');
  const asetDasar = ASET_DASAR.includes(url.pathname) || asetBuild;
  if (asetDasar) {
    event.respondWith(
      caches.match(request).then((cached) => cached || fetch(request).then((response) => {
        const salinan = response.clone();
        caches.open(CACHE).then((cache) => cache.put(request, salinan));
        return response;
      }))
    );
    return;
  }

  // Navigasi halaman: selalu jaringan dulu, tidak di-cache.
  // Bila offline, tampilkan halaman offline tanpa data.
  if (request.mode === 'navigate') {
    event.respondWith(
      fetch(request).catch(() => caches.match('/pwa/offline'))
    );
  }
  // Permintaan lain (data, API, aset build) dibiarkan ke jaringan.
});
