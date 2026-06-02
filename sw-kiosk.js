const CACHE = 'tt-v9-kiosk';
const KIOSK_MANIFEST = {
  "name": "TapTapos Kiosk",
  "short_name": "TapTapos",
  "description": "Order from your favorite store.",
  "start_url": "/kiosk/",
  "display": "standalone",
  "background_color": "#FAFAF7",
  "theme_color": "#C53030",
  "orientation": "portrait-primary",
  "categories": ["food", "utilities"],
  "icons": [
    {"src": "/icon-192x192.png", "sizes": "192x192", "type": "image/png"},
    {"src": "/icon-512x512.png", "sizes": "512x512", "type": "image/png"}
  ]
};

const PRECACHE = [
  '/kiosk/',
  '/favicon.png',
  '/icon-192x192.png',
  '/icon-512x512.png',
  '/assets/css/kiosk.css',
];

self.addEventListener('install', e => {
  self.skipWaiting();
  e.waitUntil(caches.open(CACHE).then(c => c.addAll(PRECACHE)));
});

self.addEventListener('activate', e => {
  e.waitUntil(
    Promise.all([
      clients.claim(),
      caches.keys().then(keys => Promise.all(
        keys.filter(k => k !== CACHE).map(k => caches.delete(k))
      ))
    ])
  );
});

self.addEventListener('fetch', e => {
  const url = new URL(e.request.url);
  const pathname = url.pathname;

  // Cache CDN scripts (jsQR) for offline use
  if (url.hostname === 'cdn.jsdelivr.net') {
    e.respondWith(
      caches.match(e.request).then(r => r || fetch(e.request).then(resp => {
        if (resp && resp.ok && resp.status === 200) {
          const clone = resp.clone();
          caches.open(CACHE).then(c => c.put(e.request, clone));
        }
        return resp;
      }))
    );
    return;
  }

  // Serve kiosk manifest from memory (bypasses InfinityFree PHP issues)
  if (pathname === '/api/kiosk/manifest.json' || pathname === '/api/kiosk/manifest.php') {
    e.respondWith(
      new Response(JSON.stringify(KIOSK_MANIFEST), {
        headers: {
          'Content-Type': 'application/json',
          'Cache-Control': 'no-store, no-cache, must-revalidate, max-age=0'
        }
      })
    );
    return;
  }

  if (
    pathname.startsWith('/kiosk/') ||
    pathname === '/' ||
    /\.(css|js|png|jpg|jpeg|webp|ico|woff2?)$/.test(pathname)
  ) {
    e.respondWith(
      caches.match(e.request).then(r => r || fetch(e.request).then(resp => {
        if (resp && resp.ok && resp.status === 200) {
          const clone = resp.clone();
          caches.open(CACHE).then(c => c.put(e.request, clone));
        }
        return resp;
      }))
    );
    return;
  }
  e.respondWith(fetch(e.request));
});