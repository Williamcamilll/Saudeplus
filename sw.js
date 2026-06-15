const CACHE_NAME = 'saude-plus-static-v2.3.0';
const STATIC_ASSETS = [
    'assets/style.css',
    'assets/app.js',
    'assets/vendor/chart.umd.min.js',
    'assets/vendor/leaflet.js',
    'assets/vendor/leaflet.css',
    'assets/vendor/images/marker-icon.png',
    'assets/vendor/images/marker-icon-2x.png',
    'assets/vendor/images/marker-shadow.png',
    'assets/favicon.svg',
    'assets/icon-192.png',
    'assets/icon-512.png',
    'assets/apple-touch-icon.png',
    'manifest.webmanifest',
    'offline.html',
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME)
            .then((cache) => cache.addAll(STATIC_ASSETS))
            .then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(
                keys
                    .filter((key) => key.startsWith('saude-plus-static-') && key !== CACHE_NAME)
                    .map((key) => caches.delete(key))
            ))
            .then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const request = event.request;

    if (request.method !== 'GET') {
        return;
    }

    const url = new URL(request.url);
    const isStaticAsset = url.origin === self.location.origin
        && (url.pathname.includes('/assets/') || url.pathname.endsWith('/manifest.webmanifest'));

    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request).catch(() => caches.match(new URL('offline.html', self.registration.scope).href))
        );
        return;
    }

    if (!isStaticAsset) {
        return;
    }

    event.respondWith(
        caches.match(request).then((cached) => {
            const network = fetch(request)
                .then((response) => {
                    if (response.ok) {
                        const copy = response.clone();
                        caches.open(CACHE_NAME).then((cache) => cache.put(request, copy));
                    }

                    return response;
                })
                .catch(() => cached);

            return cached || network;
        })
    );
});
