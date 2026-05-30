const CACHE = 'tt-v5';
const ADM_MANIFEST = {
  "name": "TapTapos","short_name": "TapTapos","description": "Self-service ordering for Filipino food and beverage businesses.","start_url": "/","display": "standalone","background_color": "#C53030","theme_color": "#C53030","orientation": "portrait-primary","categories": ["business","food","utilities"],"icons":[{"src":"/icon-192x192.png","sizes":"192x192","type":"image/png"},{"src":"/icon-512x512.png","sizes":"512x512","type":"image/png"}]
};
const KSK_MANIFEST = {
  "name": "TapTapos Kiosk","short_name": "Order","description": "Order from your favorite store.","start_url": "/kiosk/","display": "standalone","background_color": "#FAFAF7","theme_color": "#C53030","orientation": "portrait-primary","categories": ["food","utilities"],"icons":[{"src":"/icon-192x192.png","sizes":"192x192","type":"image/png"},{"src":"/icon-512x512.png","sizes":"512x512","type":"image/png"}]
};

const PRECACHE = [
  '/',
  '/favicon.png',
  '/icon-192x192.png',
  '/icon-512x512.png',
  '/assets/css/style.css?v=1779900200',
  '/assets/js/api.js?v=1779900200',
];

self.addEventListener('install', e => {
  self.skipWaiting();
  e.waitUntil(caches.open(CACHE).then(c => c.addAll(PRECACHE)));
});

self.addEventListener('activate', e => {
  e.waitUntil(
    Promise.all([
      clients.claim(),
      caches.keys().then(keys => Promise.all(keys.filter(k => k !== CACHE).map(k => caches.delete(k))))
    ])
  );
});

self.addEventListener('fetch', e => {
  const url = new URL(e.request.url);
  if (url.origin !== location.origin) { e.respondWith(networkFirst(e.request)); return; }

  if (url.pathname === '/manifest.json') {
    e.respondWith(manifestResponse(ADM_MANIFEST));
    return;
  }
  if (url.pathname === '/manifest-kiosk.json') {
    e.respondWith(manifestResponse(KSK_MANIFEST));
    return;
  }

  if (url.pathname.startsWith('/api/')) {
    e.respondWith(networkFirst(e.request));
    return;
  }
  if (/\.(css|js|png|jpg|jpeg|gif|svg|webp|woff2?|ico)$/i.test(url.pathname)) {
    e.respondWith(cacheFirst(e.request));
    return;
  }
  if (url.pathname.endsWith('.html') || url.pathname === '/' || !url.pathname.includes('.')) {
    e.respondWith(networkFirst(e.request));
    return;
  }
  e.respondWith(networkFirst(e.request));
});

function manifestResponse(data) {
  const body = JSON.stringify(data);
  const headers = new Headers({'Content-Type': 'application/json','Cache-Control': 'no-cache'});
  return new Response(body, { headers });
}

async function cacheFirst(req) {
  const cached = await caches.match(req);
  if (cached) return cached;
  try {
    const res = await fetch(req);
    if (res.ok && req.method === 'GET') {
      const clone = res.clone();
      caches.open(CACHE).then(c => c.put(req, clone));
    }
    return res;
  } catch {
    return new Response('Offline', { status: 503 });
  }
}

self.addEventListener('push', e => {
  let data = { title: 'TapTapos', body: '', icon: '/icon-192x192.png', badge: '/icon-192x192.png', vibrate: [100, 80, 100] };
  try {
    if (e.data) data = Object.assign(data, e.data.json());
  } catch {}
  const orderId = data.data?.order_id || Date.now();
  const opts = {
    body: data.body,
    icon: data.icon,
    badge: data.badge,
    vibrate: data.vibrate,
    tag: 'tt-order-' + orderId,
    renotify: true,
    requireInteraction: true,
    silent: false,
    data: data.data || {},
  };
  e.waitUntil(self.registration.showNotification(data.title, opts));
});

self.addEventListener('pushsubscriptionchange', e => {
  const sub = e.newSubscription;
  if (!sub) return;
  const auth = sub.toJSON();
  fetch('/api/push/subscribe.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ endpoint: auth.endpoint, auth_key: auth.keys.auth, p256dh_key: auth.keys.p256dh }),
  }).catch(() => {});
});

self.addEventListener('notificationclick', e => {
  e.notification.close();
  const target = e.notification.data?.url || '/admin/orders.html';
  e.waitUntil(clients.matchAll({ type: 'window' }).then(wins => {
    for (const w of wins) { if (w.url.includes('/admin/')) { w.focus(); return; } }
    clients.openWindow(target);
  }));
});

async function networkFirst(req) {
  try {
    const res = await fetch(req);
    if (res.ok && req.method === 'GET') {
      const clone = res.clone();
      caches.open(CACHE).then(c => c.put(req, clone));
    }
    return res;
  } catch {
    const cached = await caches.match(req);
    if (cached) return cached;
    return new Response('Offline', { status: 503 });
  }
}
