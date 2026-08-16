const CACHE_NAME = 'gede-marketplace-pwa-v2';
const OFFLINE_URL = '/offline.html';
const STATIC_ASSETS = [
  OFFLINE_URL,
  '/manifest.json',
  '/icon-192.png',
  '/icon-512.png',
];

// Private URL prefixes — NEVER cache, always fetch from network
const PRIVATE_PREFIXES = [
  '/dashboard',
  '/booking',
  '/payment',
  '/admin',
  '/basecamp/dashboard',
  '/api/',
  '/login',
  '/register',
  '/logout',
  '/profile',
  '/notifications',
  '/ticket',
  '/invoice',
  '/referral',
  '/cashback',
  '/wishlists',
  '/wishlist',
  '/download-form',
];

function isPrivateUrl(url) {
  try {
    const pathname = new URL(url).pathname;
    return PRIVATE_PREFIXES.some(prefix => pathname.startsWith(prefix));
  } catch (e) {
    return false;
  }
}

// Install Event
self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME).then((cache) => {
      console.log('[SW v2] Caching offline fallback & icons...');
      return cache.addAll(STATIC_ASSETS);
    })
  );
  self.skipWaiting();
});

// Activate Event — delete ALL old caches to force fresh load on mobile
self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((keys) => {
      return Promise.all(
        keys.map((key) => {
          if (key !== CACHE_NAME) {
            console.log('[SW v2] Deleting old cache:', key);
            return caches.delete(key);
          }
        })
      );
    })
  );
  self.clients.claim();
});

// Fetch Event
self.addEventListener('fetch', (event) => {
  // Only handle GET requests
  if (event.request.method !== 'GET') return;

  const url = event.request.url;

  // Private/authenticated pages: bypass SW entirely — always go to network
  // This prevents stale dashboard/booking data on mobile browsers
  if (isPrivateUrl(url)) {
    event.respondWith(fetch(event.request));
    return;
  }

  // HTML navigation: network-first, fallback to offline page only on failure
  if (event.request.mode === 'navigate') {
    event.respondWith(
      fetch(event.request).catch(() => caches.match(OFFLINE_URL))
    );
    return;
  }

  // Static Vite assets (/build/): cache-first — safe because Vite uses content hashing
  // All other assets: network-first
  event.respondWith(
    caches.match(event.request).then((cachedResponse) => {
      if (cachedResponse && url.includes('/build/')) {
        return cachedResponse;
      }
      return fetch(event.request).then((networkResponse) => {
        // Cache only Vite hashed assets
        if (networkResponse.ok && url.includes('/build/')) {
          const cloned = networkResponse.clone();
          caches.open(CACHE_NAME).then(cache => cache.put(event.request, cloned));
        }
        return networkResponse;
      }).catch(() => cachedResponse || caches.match(OFFLINE_URL));
    })
  );
});
