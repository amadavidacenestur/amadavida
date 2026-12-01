/* global assetCache, buildAssetPaths */

const cachePrefix = 'amada-vida-assets-';
const buildAssets = new Set(buildAssetPaths);
const brandAssets = new Set([
    '/brand/dm-sans-latin.woff2',
    '/brand/logo.webp',
    '/brand/pwa-192.png',
    '/brand/pwa-512.png',
]);

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches
            .keys()
            .then((keys) =>
                Promise.all(
                    keys
                        .filter(
                            (key) =>
                                key.startsWith(cachePrefix) &&
                                key !== assetCache,
                        )
                        .map((key) => caches.delete(key)),
                ),
            )
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('fetch', (event) => {
    const { request } = event;
    const url = new URL(request.url);

    if (
        request.method !== 'GET' ||
        request.mode === 'navigate' ||
        request.headers.has('X-Inertia') ||
        url.origin !== self.location.origin ||
        url.search ||
        (!buildAssets.has(url.pathname) && !brandAssets.has(url.pathname))
    )
        return;

    event.respondWith(loadAsset(request));
});

async function loadAsset(request) {
    const cache = await caches.open(assetCache);
    const cached = await cache.match(request);
    if (cached) return cached;

    const response = await fetch(request);
    const contentType = response.headers.get('Content-Type') ?? '';
    const cacheControl = response.headers.get('Cache-Control') ?? '';

    if (
        response.status === 200 &&
        !response.redirected &&
        /^(?:text\/(?:css|javascript)|application\/javascript|font\/|image\/)/i.test(
            contentType,
        ) &&
        !/\b(?:private|no-store)\b/i.test(cacheControl)
    ) {
        await cache.put(request, response.clone()).catch(() => undefined);
    }

    return response;
}

self.addEventListener('push', (event) => {
    event.waitUntil(
        self.registration.showNotification('Amada Vida', {
            body: 'Tienes una nueva notificación. Abre la plataforma para consultarla.',
            icon: '/brand/pwa-192.png',
            tag: 'amada-vida-update',
        }),
    );
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const dashboard = new URL('/dashboard', self.location.origin).href;

    event.waitUntil(
        self.clients.matchAll({ type: 'window' }).then((windows) => {
            const existing = windows.find((window) => window.url === dashboard);

            return existing ? existing.focus() : self.clients.openWindow(dashboard);
        }),
    );
});
