const CACHE_VERSION   = 'v1';
const STATIC_CACHE    = `craque-static-${CACHE_VERSION}`;
const DYNAMIC_CACHE   = `craque-dynamic-${CACHE_VERSION}`;
const PRECACHE_ASSETS = ['/offline.html'];

// ── Install: pré-cache de assets críticos ───────────────────────────────────
self.addEventListener('install', event => {
    event.waitUntil(
        caches.open(STATIC_CACHE).then(cache => cache.addAll(PRECACHE_ASSETS))
    );
    self.skipWaiting();
});

// ── Activate: remove caches antigos ─────────────────────────────────────────
self.addEventListener('activate', event => {
    event.waitUntil(
        caches.keys().then(keys =>
            Promise.all(
                keys
                    .filter(key => key !== STATIC_CACHE && key !== DYNAMIC_CACHE)
                    .map(key => caches.delete(key))
            )
        )
    );
    self.clients.claim();
});

// ── Fetch: estratégia inteligente por tipo de recurso ───────────────────────
self.addEventListener('fetch', event => {
    const { request } = event;
    const url = new URL(request.url);

    // Ignora não-GET e cross-origin
    if (request.method !== 'GET' || url.origin !== location.origin) return;

    // Ignora Reverb WebSocket e rotas de API internas
    if (url.pathname.startsWith('/broadcasting/') || url.pathname.startsWith('/sanctum/')) return;

    // Assets estáticos (JS, CSS, imagens, fontes) → Cache-First
    if (/\.(js|css|png|jpg|jpeg|svg|webp|ico|woff2?|ttf)(\?.*)?$/.test(url.pathname)) {
        event.respondWith(
            caches.match(request).then(cached => {
                if (cached) return cached;
                return fetch(request).then(response => {
                    if (response.ok) {
                        const clone = response.clone();
                        caches.open(STATIC_CACHE).then(cache => cache.put(request, clone));
                    }
                    return response;
                });
            })
        );
        return;
    }

    // Navegação (HTML) → Network-First com fallback offline
    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request)
                .then(response => {
                    // Cache dinâmico das páginas recentes
                    const clone = response.clone();
                    caches.open(DYNAMIC_CACHE).then(cache => cache.put(request, clone));
                    return response;
                })
                .catch(() =>
                    caches.match(request).then(cached => cached ?? caches.match('/offline.html'))
                )
        );
        return;
    }

    // Demais requisições → Network-First
    event.respondWith(
        fetch(request).catch(() => caches.match(request))
    );
});

// ── Push Notifications ───────────────────────────────────────────────────────
self.addEventListener('push', event => {
    if (!event.data) return;

    let data;
    try {
        data = event.data.json();
    } catch {
        data = { title: 'Craque do Bolão', body: event.data.text() };
    }

    const {
        title  = 'Craque do Bolão',
        body   = '',
        icon   = '/icons/icon-192x192.png',
        badge  = '/icons/badge-72x72.png',
        url    = '/dashboard',
    } = data;

    event.waitUntil(
        self.registration.showNotification(title, {
            body,
            icon,
            badge,
            data:    { url },
            vibrate: [200, 100, 200],
            tag:     'craque-notification',
            renotify: true,
        })
    );
});

// ── Clique na notificação ────────────────────────────────────────────────────
self.addEventListener('notificationclick', event => {
    event.notification.close();
    const targetUrl = event.notification.data?.url ?? '/dashboard';

    event.waitUntil(
        clients.matchAll({ type: 'window', includeUncontrolled: true }).then(clientList => {
            const existing = clientList.find(c => 'focus' in c);
            if (existing) {
                existing.navigate(targetUrl);
                return existing.focus();
            }
            return clients.openWindow(targetUrl);
        })
    );
});
