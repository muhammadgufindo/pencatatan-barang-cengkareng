// Service worker minimal: aset statis di-cache supaya aplikasi terbuka cepat di sinyal lemah.
// Halaman & data tetap selalu diambil dari server (tidak ada data basi).
const CACHE = 'jepret-v1';
const ASSETS = ['/css/app.css', '/js/app.js', '/fonts/plus-jakarta-sans.woff2', '/icon.svg'];

self.addEventListener('install', (e) => {
  e.waitUntil(caches.open(CACHE).then((c) => c.addAll(ASSETS)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (e) => {
  e.waitUntil(caches.keys().then((keys) => Promise.all(keys.filter((k) => k !== CACHE).map((k) => caches.delete(k)))).then(() => self.clients.claim()));
});

self.addEventListener('fetch', (e) => {
  const url = new URL(e.request.url);
  if (e.request.method !== 'GET' || url.origin !== location.origin || !ASSETS.some((a) => url.pathname === a)) return;
  // stale-while-revalidate untuk aset statis
  e.respondWith(caches.open(CACHE).then(async (cache) => {
    const cached = await cache.match(e.request, { ignoreSearch: true });
    const network = fetch(e.request).then((res) => { if (res.ok) cache.put(e.request, res.clone()); return res; }).catch(() => cached);
    return cached || network;
  }));
});
