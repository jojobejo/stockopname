'use strict';

// Isolate caches from other applications on the same origin.
const CACHE_PREFIX = 'stockopname-pwa-' + encodeURIComponent(self.registration.scope) + '-';
const CACHE_NAME = CACHE_PREFIX + 'v1';
const OFFLINE_URL = new URL('offline.html', self.registration.scope).href;
const PUBLIC_FILES = [
  OFFLINE_URL,
  new URL('assets/images/app-icon-192.png', self.registration.scope).href,
  new URL('assets/images/app-icon-512.png', self.registration.scope).href
];

self.addEventListener('install', function (event) {
  event.waitUntil(caches.open(CACHE_NAME).then(function (cache) {
    return cache.addAll(PUBLIC_FILES);
  }));
  // Existing tabs finish before an update activates; never reload a stock form.
});

self.addEventListener('activate', function (event) {
  event.waitUntil(caches.keys().then(function (names) {
    return Promise.all(names.filter(function (name) {
      return name.startsWith(CACHE_PREFIX) && name !== CACHE_NAME;
    }).map(function (name) { return caches.delete(name); }));
  }).then(function () { return self.clients.claim(); }));
});

self.addEventListener('fetch', function (event) {
  const request = event.request;
  const url = new URL(request.url);
  if (request.method !== 'GET' || url.origin !== self.location.origin ||
      !url.href.startsWith(self.registration.scope)) return;

  if (request.mode === 'navigate') {
    // Authenticated HTML, API responses, reports and transactions stay on the network.
    event.respondWith(fetch(request).catch(function () {
      return caches.open(CACHE_NAME).then(function (cache) {
        return cache.match(OFFLINE_URL);
      }).then(function (response) {
        return response || new Response('Koneksi terputus. Hubungkan kembali ke server.', {
          status: 503, headers: { 'Content-Type': 'text/plain; charset=utf-8' }
        });
      });
    }));
  } else if (PUBLIC_FILES.includes(url.href)) {
    event.respondWith(caches.open(CACHE_NAME).then(function (cache) {
      return cache.match(request);
    }).then(function (response) { return response || fetch(request); }));
  }
});
