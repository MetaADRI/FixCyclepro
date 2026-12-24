const CACHE = 'fixcycle-v3';
const OFFLINE_URL = '/offline';

const PRECACHE = [
    OFFLINE_URL,
    '/manifest.webmanifest?v=3',
    '/images/fixcycle-splash-192.png',
    '/images/fixcycle-splash-512.png',
    '/images/fixcycle-splash-maskable-192.png',
    '/images/fixcycle-splash-maskable-512.png',
    '/images/fixcycle-splash-apple-touch.png',
    '/images/fixcycle-logo.png',
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE).then((cache) => cache.addAll(PRECACHE)).then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches
            .keys()
            .then((keys) => Promise.all(keys.filter((k) => k !== CACHE).map((k) => caches.delete(k))))
            .then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const { request } = event;
    const url = new URL(request.url);

    if (request.method !== 'GET') return;

    // Same-origin API calls: network only, no caching (fresh token/auth data).
    if (url.origin === location.origin && url.pathname.startsWith('/api/')) return;

    // Manifest: network-first so splash icon updates reach installed PWAs.
    if (url.origin === location.origin && url.pathname === '/manifest.webmanifest') {
        event.respondWith(
            fetch(request).then((response) => {
                const copy = response.clone();
                caches.open(CACHE).then((cache) => cache.put(request, copy));
                return response;
            }).catch(() => caches.match(request) || caches.match('/manifest.webmanifest?v=3'))
        );
        return;
    }

    // Built assets and icons: cache-first.
    if (
        url.origin === location.origin &&
        (url.pathname.startsWith('/build/') ||
            url.pathname.startsWith('/icons/') ||
            url.pathname.startsWith('/images/'))
    ) {
        event.respondWith(
            caches.match(request).then(
                (cached) =>
                    cached ||
                    fetch(request).then((response) => {
                        const copy = response.clone();
                        caches.open(CACHE).then((cache) => cache.put(request, copy));
                        return response;
                    })
            )
        );
        return;
    }

    // Navigations: network-first with offline fallback (cache the page once online).
    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request)
                .then((response) => {
                    const copy = response.clone();
                    caches.open(CACHE).then((cache) => cache.put(request, copy));
                    return response;
                })
                .catch(() =>
                    caches.match(request).then((cached) => cached || caches.match(OFFLINE_URL))
                )
        );
    }
});