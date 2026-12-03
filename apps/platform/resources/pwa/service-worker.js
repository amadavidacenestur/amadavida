/* global assetCache, buildAssetPaths */

const cachePrefix = 'amada-vida-assets-';
const buildAssets = new Set(buildAssetPaths);
const brandAssets = new Set([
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
    event.waitUntil(receivePush(event));
});

async function receivePush(event) {
    let update;
    try {
        update = event.data?.json()?.data;
    } catch {
        update = null;
    }

    const windows = await self.clients.matchAll({
        type: 'window',
        includeUncontrolled: true,
    });
    const validUpdate =
        update?.type === 'platform-update' &&
        Number.isInteger(update.recipient);
    const focused = validUpdate
        ? windows.find(
              (window) =>
                  window.visibilityState === 'visible' && window.focused,
          )
        : null;

    if (validUpdate) {
        for (const window of windows) {
            if (window === focused) continue;
            try {
                window.postMessage(update);
            } catch {
                // A tab may close while the push is being handled.
            }
        }
    }
    const played = focused ? await requestChime(focused, update) : false;

    const test = validUpdate && update.test === true;
    await self.registration.showNotification('Amada Vida', {
        body: test
            ? 'Esta es una notificación de prueba.'
            : 'Tienes una nueva notificación. Abre la plataforma para consultarla.',
        data: { test },
        icon: '/brand/pwa-192.png',
        tag: test ? 'amada-vida-test' : 'amada-vida-update',
        renotify: true,
        silent: played,
    });
}

function requestChime(window, update) {
    return new Promise((resolve) => {
        const { port1, port2 } = new MessageChannel();
        const finish = (played) => {
            clearTimeout(timeout);
            port1.close();
            resolve(played);
        };
        const timeout = setTimeout(() => finish(false), 350);
        port1.onmessage = ({ data }) => finish(data?.played === true);
        try {
            window.postMessage({ ...update, playSound: true }, [port2]);
        } catch {
            finish(false);
        }
    });
}

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const destination = event.notification.data?.test
        ? '/dashboard'
        : '/notificaciones';
    const inbox = new URL(destination, self.location.origin).href;

    event.waitUntil(
        self.clients.matchAll({ type: 'window' }).then((windows) => {
            const existing = windows.find((window) => window.url === inbox);

            return existing ? existing.focus() : self.clients.openWindow(inbox);
        }),
    );
});
