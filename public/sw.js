/* PHS service worker.
 * - Static, fingerprinted assets (/build, images, icons, fonts) are cached for fast loads.
 * - Pages and data are NEVER cached (they contain personal data and are always fetched fresh).
 * - If the network is down, navigations show /offline.html.
 * Bump VERSION to force clients to drop old caches. */
const VERSION = 'phs-v2-3';
const STATIC = `static-${VERSION}`;
const PRECACHE = ['/offline.html', '/manifest.webmanifest', '/images/Logo_PHS_200x200.png', '/icons/icon-192x192.png', '/icons/icon-512x512.png'];
const MAX_ENTRIES = 120;

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(STATIC).then((c) => c.addAll(PRECACHE)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys.filter((k) => k !== STATIC).map((k) => caches.delete(k))))
            .then(() => self.clients.claim()),
    );
});

async function trim(cache) {
    const keys = await cache.keys();
    if (keys.length > MAX_ENTRIES) await Promise.all(keys.slice(0, keys.length - MAX_ENTRIES).map((k) => cache.delete(k)));
}

self.addEventListener('fetch', (event) => {
    const req = event.request;
    if (req.method !== 'GET') return;

    const url = new URL(req.url);
    if (url.origin !== self.location.origin) return;
    if (req.headers.get('X-Inertia') || req.headers.get('X-Requested-With')) return; // app data: always live

    // Page navigations: network only; offline page when the network fails.
    if (req.mode === 'navigate') {
        event.respondWith(fetch(req).catch(() => caches.match('/offline.html')));
        return;
    }

    // Static assets: cache first.
    const isStatic = url.pathname.startsWith('/build/') || /\.(?:png|jpe?g|svg|webp|ico|woff2?)$/i.test(url.pathname);
    if (!isStatic) return;

    event.respondWith(
        caches.open(STATIC).then(async (cache) => {
            const hit = await cache.match(req);
            if (hit) return hit;
            const res = await fetch(req);
            if (res.ok) {
                cache.put(req, res.clone());
                trim(cache);
            }
            return res;
        }),
    );
});
