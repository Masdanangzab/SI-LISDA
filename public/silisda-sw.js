// Hanya berkas statis publik yang disimpan. Halaman, data, dan token tidak pernah masuk cache.
// Saat luring, silisda-offline.html menyediakan formulir lapor kosong yang antreannya disimpan di perangkat.
const CACHE = 'silisda-static-v5', base = new URL('./', self.location.href);
const assets = ['silisda.css', 'silisda-app.js', 'silisda-pwa.js', 'silisda.webmanifest', 'silisda-icon.svg', 'silisda-logo.svg', 'fonts/jakarta.woff2', 'silisda-offline.html', 'silisda-192.png', 'silisda-512.png'].map(x => new URL(x, base).href);
self.addEventListener('install', e => e.waitUntil(caches.open(CACHE).then(c => c.addAll(assets.map(u => new Request(u, { cache: 'reload' })))).then(() => self.skipWaiting())));
self.addEventListener('activate', e => e.waitUntil(caches.keys().then(k => Promise.all(k.filter(x => x.startsWith('silisda-static-') && x !== CACHE).map(x => caches.delete(x)))).then(() => self.clients.claim())));
self.addEventListener('fetch', e => {
  const u = new URL(e.request.url);
  if (e.request.method !== 'GET' || u.origin !== self.location.origin) return;
  const clean = u.origin + u.pathname;
  if (assets.includes(clean)) { e.respondWith(fetch(e.request).then(r => { if (r.ok) { const c = r.clone(); caches.open(CACHE).then(x => x.put(clean, c)); } return r; }).catch(() => caches.match(clean))); return; }
  if (e.request.mode === 'navigate') e.respondWith(fetch(e.request).catch(() => caches.match(new URL('silisda-offline.html', base).href)));
});
