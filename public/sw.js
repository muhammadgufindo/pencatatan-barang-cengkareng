// Service worker minimal: aset statis di-cache supaya aplikasi terbuka cepat di sinyal lemah.
// Kunci cache = URL lengkap termasuk ?v=<versi>, jadi CSS/JS baru selalu langsung dipakai.
// Halaman & data selalu diambil dari server.
const CACHE = 'jepret-v3';
const STATIC = /^\/(css|js|fonts)\/|^\/icon/;

self.addEventListener('install', () => self.skipWaiting());

self.addEventListener('activate', (e) => {
  e.waitUntil(caches.keys().then((keys) => Promise.all(keys.filter((k) => k !== CACHE).map((k) => caches.delete(k)))).then(() => self.clients.claim()));
});

self.addEventListener('fetch', (e) => {
  const url = new URL(e.request.url);
  if (e.request.method !== 'GET' || url.origin !== location.origin || !STATIC.test(url.pathname)) return;
  e.respondWith(caches.open(CACHE).then(async (cache) => {
    const cached = await cache.match(e.request);
    if (cached) return cached;
    const res = await fetch(e.request);
    if (res.ok) cache.put(e.request, res.clone());
    return res;
  }));
});
