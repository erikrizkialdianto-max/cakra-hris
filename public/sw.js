/*
 * Service worker CakraHR (absensi mobile).
 * - Aset hasil Vite (/build/) dan gambar: cache-first (hash nama file berubah tiap rilis).
 * - Navigasi: network-first, cadangan cache halaman absen untuk buka offline.
 * - POST absen tidak ditangani di sini; antrean offline ditangani halaman
 *   (localStorage) lalu dikirim saat 'online' — lihat mobile.blade.php.
 */
const CACHE = 'cakra-pwa-v1';
const PRECACHE = [
    '/manifest.webmanifest',
    '/images/icon-192.png',
    '/images/icon-512.png',
    '/images/logo.png',
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE).then((cache) => cache.addAll(PRECACHE)),
    );
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys.filter((k) => k !== CACHE).map((k) => caches.delete(k))))
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('fetch', (event) => {
    const { request } = event;
    if (request.method !== 'GET') return;

    const url = new URL(request.url);
    if (url.origin !== self.location.origin) return;

    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request)
                .then((response) => {
                    const copy = response.clone();
                    caches.open(CACHE).then((cache) => cache.put(request, copy));
                    return response;
                })
                .catch(async () => {
                    const cached = await caches.match(request);
                    if (cached) return cached;
                    return caches.match('/m/absen');
                }),
        );
        return;
    }

    if (url.pathname.startsWith('/build/') || /\.(?:png|jpe?g|svg|ico|webp)$/i.test(url.pathname)) {
        event.respondWith(
            caches.match(request).then((cached) => {
                if (cached) return cached;
                return fetch(request).then((response) => {
                    const copy = response.clone();
                    caches.open(CACHE).then((cache) => cache.put(request, copy));
                    return response;
                });
            }),
        );
    }
});
