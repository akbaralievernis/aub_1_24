/*!
 * OkuSpace · Service Worker
 * Стратегии:
 *  - precache: ядро статики при install
 *  - cache-first: статика (CSS/JS/иконки/шрифты)
 *  - network-first: HTML-страницы (свежие данные важнее)
 *  - offline: при отсутствии сети → /offline.html
 */
const CACHE_NAME = 'okuspace-v1';
const PRECACHE   = [
    '/',
    '/index.php',
    '/style.css',
    '/assets/css/components.css',
    '/assets/js/app.js',
    '/manifest.webmanifest',
    '/offline.html',
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME)
            .then((cache) => cache.addAll(PRECACHE).catch(() => null))
            .then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) =>
            Promise.all(keys.filter((k) => k !== CACHE_NAME).map((k) => caches.delete(k)))
        ).then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const req = event.request;
    if (req.method !== 'GET') return;

    const url = new URL(req.url);

    // Не кэшируем API, AI-proxy, админку и POST-ы
    if (url.pathname.startsWith('/api/')
        || url.pathname.startsWith('/admin/')
        || url.pathname.startsWith('/deutsch_ai_proxy.php')
        || url.pathname.startsWith('/ai_')
        || url.pathname === '/api_ping.php') {
        return;
    }

    // HTML — network-first
    if (req.headers.get('Accept')?.includes('text/html')) {
        event.respondWith(
            fetch(req)
                .then((res) => {
                    const copy = res.clone();
                    caches.open(CACHE_NAME).then((c) => c.put(req, copy)).catch(() => {});
                    return res;
                })
                .catch(() => caches.match(req).then((cached) => cached || caches.match('/offline.html')))
        );
        return;
    }

    // Статика — cache-first
    event.respondWith(
        caches.match(req).then((cached) => {
            if (cached) return cached;
            return fetch(req)
                .then((res) => {
                    if (res.ok && url.origin === self.location.origin) {
                        const copy = res.clone();
                        caches.open(CACHE_NAME).then((c) => c.put(req, copy)).catch(() => {});
                    }
                    return res;
                })
                .catch(() => caches.match('/offline.html'));
        })
    );
});
