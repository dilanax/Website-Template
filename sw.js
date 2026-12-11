const CACHE_NAME = '4mencollection-pwa-v1';

// Install Event - Fast Activation
self.addEventListener('install', (event) => {
  self.skipWaiting();
});

// Activate Event - Clean old caches
self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((keys) => {
      return Promise.all(
        keys.filter((key) => key !== CACHE_NAME).map((key) => caches.delete(key))
      );
    })
  );
  self.clients.claim();
});

// Fetch Event - Network first with safe dynamic caching
self.addEventListener('fetch', (event) => {
  const request = event.request;
  if (request.method !== 'GET') return;

  const url = new URL(request.url);

  // Skip dynamic backend routes, payments, admin, and cart AJAX
  if (
    url.pathname.includes('/admin') ||
    url.pathname.includes('/checkout') ||
    url.pathname.includes('/payhere') ||
    url.pathname.includes('ajax') ||
    url.pathname.includes('/api')
  ) {
    return;
  }

  event.respondWith(
    fetch(request)
      .then((networkResponse) => {
        // Cache static assets and self-origin pages
        if (
          networkResponse &&
          networkResponse.status === 200 &&
          (url.pathname.match(/\.(css|js|png|jpg|jpeg|webp|svg|woff2)$/) || url.origin === location.origin)
        ) {
          const responseToCache = networkResponse.clone();
          caches.open(CACHE_NAME).then((cache) => {
            cache.put(request, responseToCache);
          });
        }
        return networkResponse;
      })
      .catch(() => caches.match(request))
  );
});