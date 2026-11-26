/* ============================================================
   DBK CRM — Service Worker (PWA)
   - Precache: shell offline + ikon
   - Static assets (build/fonts/icons): cache-first
   - Navigasi halaman: network-first → fallback offline
   ============================================================ */

const VERSION = 'dbk-crm-v3';
const OFFLINE_URL = '/offline';

const PRECACHE = [
    OFFLINE_URL,
    '/icons/icon-192.png',
    '/icons/icon-512.png',
    '/manifest.webmanifest',
    '/assets/app.css',
    '/assets/app.js',
    '/assets/fonts.css',
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(VERSION).then((cache) => cache.addAll(PRECACHE)).then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys.filter((k) => k !== VERSION).map((k) => caches.delete(k))))
            .then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const { request } = event;
    if (request.method !== 'GET') return;

    const url = new URL(request.url);
    if (url.origin !== self.location.origin) {
        // Font Google — cache-first dengan penyimpanan terbatas
        if (/fonts\.(gstatic|googleapis)\.com/.test(url.hostname)) {
            event.respondWith(cacheFirst(request));
        }
        return;
    }

    // Aset statis & ikon (immutable) → cache-first
    if (url.pathname.startsWith('/assets/') || url.pathname.startsWith('/icons/') || url.pathname.startsWith('/build/')) {
        event.respondWith(cacheFirst(request));
        return;
    }

    // Navigasi halaman → network-first, fallback offline
    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request)
                .then((response) => {
                    const copy = response.clone();
                    caches.open(VERSION).then((cache) => cache.put(request, copy)).catch(() => {});
                    return response;
                })
                .catch(() => caches.match(request).then((cached) => cached || caches.match(OFFLINE_URL)))
        );
        return;
    }

    // Asset same-origin lainnya → stale-while-revalidate
    event.respondWith(staleWhileRevalidate(request));
});

async function cacheFirst(request) {
    const cached = await caches.match(request);
    if (cached) return cached;
    try {
        const response = await fetch(request);
        if (response.ok) {
            const copy = response.clone();
            (await caches.open(VERSION)).put(request, copy);
        }
        return response;
    } catch {
        return cached || Response.error();
    }
}

async function staleWhileRevalidate(request) {
    const cache = await caches.open(VERSION);
    const cached = await cache.match(request);
    const fetchPromise = fetch(request)
        .then((response) => {
            if (response.ok) cache.put(request, response.clone());
            return response;
        })
        .catch(() => cached);
    return cached || fetchPromise;
}
