// Jalil Traders — Main Offline Phase 1 service worker.
// Driver SW (driver-sw.js) se alag hai; yeh sirf main system (counter POS /
// office) pages ko offline chalane ke liye hai. Registration sirf tab hoti
// hai jab page par main-offline-enabled meta mojood ho (main-offline.js).
const CACHE_VERSION = 'v4';
const PAGES_CACHE = `jt-main-pages-${CACHE_VERSION}`;
const ASSETS_CACHE = `jt-main-assets-${CACHE_VERSION}`;
let isWarmingPages = false;

// Offline mein khulne wale main pages (network-first + cache fallback).
const WARM_PAGES = [
    '/dashboard',
    '/sales/create',
    '/sales',
    '/payments/create',
    '/payments',
    '/customers',
    '/customers/create',
    '/expenses/create',
    '/expenses',
    '/offline-reviews',
    '/offline-reports',
    '/offline-sync-history',
    '/purchases/create',
    '/purchases',
    '/suppliers/create',
    '/suppliers',
    '/sale-returns/create',
    '/sale-returns',
    '/stock-assignments/create',
    '/stock-assignments',
    '/stocks/create',
    '/stocks',
    '/products/create',
    '/products',
    '/categories/create',
    '/categories',
    '/units/create',
    '/units',
    '/warehouses/create',
    '/warehouses',
    '/locations/create',
    '/locations',
    '/vehicles/create',
    '/vehicles',
    '/users/create'
];

// Detail pages jo offline kaam ke liye cache ho sakti hain
// (purchase payment form, stock return form)
const CACHEABLE_PAGE_PATTERNS = [
    /^\/purchases\/\d+$/,
    /^\/stock-assignments\/\d+\/return$/,
    /^\/stock-assignments\/\d+$/,
    /^\/(products|categories|units|warehouses|locations|vehicles)\/\d+\/edit$/
];

const PRECACHE_ASSETS = [
    '/js/main-offline.js',
    '/js/thermal-printer.js',
    '/images/favicon.png',
    'https://code.jquery.com/jquery-3.6.0.min.js',
    'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css',
    'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js',
    'https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css',
    'https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js',
    'https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js'
];

async function warmPagesSequentially(urls) {
    if (isWarmingPages) return;
    isWarmingPages = true;
    try {
        const pagesCache = await caches.open(PAGES_CACHE);
        for (const url of urls) {
            try {
                const res = await fetch(url, { credentials: 'include' });
                if (res && res.ok && !res.redirected) {
                    await pagesCache.put(url, res);
                }
            } catch (_) {
                // Individual page offline/network error ignore karein
            }
            await new Promise((r) => setTimeout(r, 250));
        }
    } finally {
        isWarmingPages = false;
    }
}

self.addEventListener('install', (event) => {
    event.waitUntil((async () => {
        const assetsCache = await caches.open(ASSETS_CACHE);
        await Promise.allSettled(
            PRECACHE_ASSETS.map((url) =>
                fetch(url, { mode: url.startsWith('http') ? 'cors' : 'same-origin' })
                    .then((res) => {
                        if (res && (res.ok || res.type === 'opaque')) {
                            return assetsCache.put(url, res);
                        }
                    })
                    .catch(() => {})
            )
        );
        await warmPagesSequentially(WARM_PAGES);
        self.skipWaiting();
    })());
});

self.addEventListener('activate', (event) => {
    event.waitUntil((async () => {
        const keys = await caches.keys();
        await Promise.all(
            keys
                .filter((k) => k.startsWith('jt-main-') && k !== PAGES_CACHE && k !== ASSETS_CACHE)
                .map((k) => caches.delete(k))
        );
        await self.clients.claim();
    })());
});

self.addEventListener('message', (event) => {
    if (!event.data || typeof event.data !== 'object') return;
    if (event.data.type === 'WARM_PAGES') {
        const urls = Array.isArray(event.data.urls) && event.data.urls.length ? event.data.urls : WARM_PAGES;
        event.waitUntil(warmPagesSequentially(urls));
    }
});

function isCacheableStatic(url) {
    if (url.origin === self.location.origin) {
        return /\.(css|js|png|jpg|jpeg|svg|webp|ico|woff2?|ttf)(\?.*)?$/i.test(url.pathname)
            || url.pathname.startsWith('/build/assets/');
    }
    return [
        'code.jquery.com',
        'cdn.jsdelivr.net',
        'cdnjs.cloudflare.com',
        'fonts.bunny.net'
    ].includes(url.hostname);
}

function isWarmPage(pathname) {
    return WARM_PAGES.includes(pathname)
        || CACHEABLE_PAGE_PATTERNS.some((re) => re.test(pathname));
}

self.addEventListener('fetch', (event) => {
    const req = event.request;
    if (req.method !== 'GET') return;

    const url = new URL(req.url);
    if (url.origin !== self.location.origin && !isCacheableStatic(url)) return;

    // Sync/auth/driver endpoints kabhi cache nahi honge.
    // Phase 4: driver pages driver SW (scope /driver/) ke hain —
    // main SW unhein bilkul nahi chhoota taake dono SW sath chal saken.
    if (
        url.pathname.startsWith('/driver/')
        || url.pathname.startsWith('/offline/')
        || url.pathname.startsWith('/api/')
        || url.pathname === '/logout'
        || url.pathname === '/login'
    ) {
        return;
    }

    // 1. HTML Page Navigations: Network-First + Offline Cache Fallback
    if (req.mode === 'navigate') {
        event.respondWith((async () => {
            const pagesCache = await caches.open(PAGES_CACHE);
            try {
                const netRes = await fetch(req);
                if (
                    netRes && netRes.ok && isWarmPage(url.pathname)
                    && (!netRes.redirected || !netRes.url.includes('/login'))
                ) {
                    pagesCache.put(url.pathname, netRes.clone()).catch(() => {});
                }
                return netRes;
            } catch (_) {
                const byPath = await pagesCache.match(url.pathname);
                if (byPath) return byPath;

                const exact = await pagesCache.match(req);
                if (exact) return exact;

                const homeFallback = await pagesCache.match('/dashboard');
                if (homeFallback) return homeFallback;

                return new Response(
                    '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Offline - Jalil Traders</title><style>body{font-family:sans-serif;background:#F1F5F9;color:#0A2540;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:20px;text-align:center}.box{background:#fff;border-radius:20px;padding:28px;max-width:380px;box-shadow:0 10px 30px rgba(10,37,64,.1);border-top:4px solid #E11D2E}a{display:inline-block;margin:8px 4px 0;padding:10px 18px;border-radius:99px;background:#0A2540;color:#fff;text-decoration:none;font-weight:800}</style></head><body><div class="box"><h2>Abhi Aap Offline Hain</h2><p>Yeh page abhi offline cache mein save nahi hua. Net on karke ek dafa kholein, ya POS par wapas jayein — wahan offline sale ho sakti hai.</p><a href="/sales/create">POS Sale</a><a href="/dashboard">Dashboard</a></div></body></html>',
                    { status: 200, headers: { 'Content-Type': 'text/html; charset=utf-8' } }
                );
            }
        })());
        return;
    }

    // 2. Static Assets (CSS, JS, Fonts, Icons): Cache-First with Background Revalidate
    if (isCacheableStatic(url)) {
        event.respondWith((async () => {
            const assetsCache = await caches.open(ASSETS_CACHE);
            const cached = await assetsCache.match(req, { ignoreSearch: false });
            const fetchPromise = fetch(req)
                .then((netRes) => {
                    if (netRes && (netRes.ok || netRes.type === 'opaque')) {
                        assetsCache.put(req, netRes.clone()).catch(() => {});
                    }
                    return netRes;
                })
                .catch(() => null);

            if (cached) {
                event.waitUntil(fetchPromise);
                return cached;
            }
            const net = await fetchPromise;
            return net || new Response('', { status: 504 });
        })());
    }
});
