/**
 * NOXARA Service Worker - PWA basic
 * Strategy:
 * - Cache: static assets (CSS/JS/SVG/fonts)
 * - Network only: API, admin, dashboard, withdraw (sensitive)
 * - Network first: HTML pages
 */

const CACHE_NAME = 'noxara-v1.0.0';
const STATIC_ASSETS = [
  '/assets/css/animations.css',
  '/assets/css/style.css',
  '/assets/css/mobile.css',
  '/assets/js/main.js',
  '/assets/js/popup.js',
  '/assets/js/mobile.js',
  '/assets/js/countdown.js',
  '/assets/js/animations.js',
  '/assets/img/icons/icons.svg',
  '/assets/img/pwa/icon-192.svg',
  '/assets/img/pwa/icon-512.svg',
];

// Patterns yang HARUS network only (jangan dicache)
const NETWORK_ONLY = [
  '/api/',
  '/admin/',
  '/pages/dashboard',
  '/pages/withdraw',
  '/pages/withdraw_confirm',
  '/pages/my_packages',
  '/pages/profile',
  '/pages/security',
  '/pages/bank_account',
  '/pages/voucher',
  '/pages/history',
  '/pages/referral',
  '/pages/notifications',
  '/auth/',
];

self.addEventListener('install', event => {
  event.waitUntil(
    caches.open(CACHE_NAME).then(cache => cache.addAll(STATIC_ASSETS).catch(() => {}))
  );
  self.skipWaiting();
});

self.addEventListener('activate', event => {
  event.waitUntil(
    caches.keys().then(keys => Promise.all(
      keys.filter(k => k !== CACHE_NAME).map(k => caches.delete(k))
    ))
  );
  self.clients.claim();
});

self.addEventListener('fetch', event => {
  const req = event.request;
  if (req.method !== 'GET') return;
  const url = new URL(req.url);

  // Network only untuk halaman sensitif
  if (NETWORK_ONLY.some(p => url.pathname.startsWith(p))) {
    return; // browser default = network
  }

  // Static asset: cache first
  if (url.pathname.match(/\.(css|js|svg|png|jpg|jpeg|webp|woff2?)$/i)) {
    event.respondWith(
      caches.match(req).then(cached => {
        if (cached) return cached;
        return fetch(req).then(res => {
          if (res.status === 200) {
            const clone = res.clone();
            caches.open(CACHE_NAME).then(c => c.put(req, clone)).catch(() => {});
          }
          return res;
        });
      })
    );
    return;
  }

  // HTML: network first, fallback cache
  if (req.mode === 'navigate' || (req.headers.get('accept') || '').includes('text/html')) {
    event.respondWith(
      fetch(req).catch(() => caches.match(req).then(c => c || caches.match('/')))
    );
  }
});
