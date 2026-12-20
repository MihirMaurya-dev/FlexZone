const CACHE_NAME = 'flexzone-static-v1';

const APP_SCOPE = self.registration.scope;
const toScopedUrl = (rel) => new URL(rel, APP_SCOPE).toString();

const PRECACHE_URLS = [
    'offline.html',
    'manifest.webmanifest',
    'icon.png',
    'assets/icons/icon-192.png',
    'assets/icons/icon-512.png',
    'css/tokens.css',
    'css/base.css',
    'css/layout.css',
    'css/components.css',
    'js/core/api.js',
    'js/core/dom.js',
    'js/core/state.js',
    'js/core/theme.js',
    'js/exercises/svg_library.js',
].map(toScopedUrl);

const STATIC_EXT_RE = /\.(?:css|js|png|jpg|jpeg|webp|svg|woff2?|webmanifest|html)$/i;

self.addEventListener('install', (event) => {
    event.waitUntil((async () => {
        const cache = await caches.open(CACHE_NAME);
        await Promise.allSettled(
            PRECACHE_URLS.map((url) => cache.add(new Request(url, { cache: 'reload' })))
        );
        await self.skipWaiting();
    })());
});

self.addEventListener('activate', (event) => {
    event.waitUntil((async () => {
        const keys = await caches.keys();
        await Promise.all(
            keys
                .filter((key) => key.startsWith('flexzone-static-') && key !== CACHE_NAME)
                .map((key) => caches.delete(key))
        );
        await self.clients.claim();
    })());
});

self.addEventListener('fetch', (event) => {
    const req = event.request;
    if (req.method !== 'GET') return;

    const url = new URL(req.url);
    if (url.origin !== self.location.origin) return;

    // Never cache API, auth, or private media endpoints
    if (url.pathname.includes('/php/')) return;

    // Network-only for PHP page navigations so CSRF tokens and session state stay fresh;
    // serve offline fallback page only when offline.
    if (req.mode === 'navigate') {
        event.respondWith((async () => {
            try {
                return await fetch(req);
            } catch {
                const cachedOffline = await caches.match(toScopedUrl('offline.html'));
                return cachedOffline || new Response('Offline', { status: 503, statusText: 'Offline' });
            }
        })());
        return;
    }

    // Stale-while-revalidate for static assets (CSS, JS modules, SVGs, icons, hero media)
    if (STATIC_EXT_RE.test(url.pathname)) {
        event.respondWith((async () => {
            const cache = await caches.open(CACHE_NAME);
            const cached = await cache.match(req, { ignoreSearch: false });

            const networkPromise = fetch(req)
                .then((res) => {
                    if (res && res.ok && res.type === 'basic') {
                        cache.put(req, res.clone());
                    }
                    return res;
                })
                .catch(() => null);

            if (cached) {
                event.waitUntil(networkPromise);
                return cached;
            }

            const fresh = await networkPromise;
            return fresh || new Response('', { status: 504, statusText: 'Gateway Timeout' });
        })());
    }
});
