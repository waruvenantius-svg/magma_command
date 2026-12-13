/* MAGMA Command - Service Worker
 * Strategi:
 *  - Halaman (navigasi): network-first, fallback ke cache & salinan offline.
 *  - Aset statis (ikon, manifest, css/js): cache-first dengan pembaruan latar.
 *  - Permintaan API: network-first, fallback ke cache terakhir.
 * Data yang disajikan dari cache selalu disertai keterangan waktu pada antarmuka.
 */

const VERSI_CACHE = 'magma-command-v2';
const KUNCI_CACHE_RUNTIME = 'magma-command-runtime-v2';

const ASET_INTI = [
    '/manifest.json',
    '/favicon.svg',
    '/icon-192.svg',
    '/icon-512.svg',
];

const BATAS_JARINGAN_MS = 4000;

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(VERSI_CACHE)
            .then((cache) => Promise.allSettled(
                ASET_INTI.map((url) => cache.add(url).catch((err) => {
                    console.warn('[SW] Gagal menyimpan aset inti:', url, err.message);
                }))
            ))
            .catch((err) => {
                console.warn('[SW] Cache tidak tersedia saat instalasi:', err.message);
            })
            .then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((kunci) => Promise.all(
                kunci
                    .filter((nama) => nama !== VERSI_CACHE && nama !== KUNCI_CACHE_RUNTIME)
                    .map((nama) => caches.delete(nama))
            ))
            .then(() => self.clients.claim())
    );
});

function batasWaktu(promise, ms) {
    return new Promise((resolve, reject) => {
        const timer = setTimeout(() => reject(new Error('timeout')), ms);
        promise.then(
            (hasil) => { clearTimeout(timer); resolve(hasil); },
            (galat) => { clearTimeout(timer); reject(galat); }
        );
    });
}

async function simpanKeCache(request, response) {
    if (!response || response.status !== 200 || response.type === 'opaque') return;
    try {
        const cache = await caches.open(KUNCI_CACHE_RUNTIME);
        await cache.put(request, response.clone());
    } catch (err) {
        console.warn('[SW] Gagal menyimpan ke cache:', err.message);
    }
}

async function strategiNavigasi(request) {
    try {
        const response = await batasWaktu(fetch(request), BATAS_JARINGAN_MS);
        await simpanKeCache(request, response.clone());
        return response;
    } catch (err) {
        const cached = await caches.match(request);
        if (cached) return cached;

        const beranda = await caches.match('/');
        if (beranda) return beranda;

        return new Response(
            '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8">' +
            '<meta name="viewport" content="width=device-width, initial-scale=1">' +
            '<title>Offline - MAGMA Command</title></head>' +
            '<body style="font-family:system-ui,sans-serif;padding:2rem;max-width:32rem;margin:auto">' +
            '<h1 style="font-size:1.25rem">Anda sedang offline</h1>' +
            '<p>Halaman ini belum pernah dibuka sebelumnya, sehingga belum tersimpan di perangkat.</p>' +
            '<p><strong>Sumber data: MAGMA Indonesia, PVMBG.</strong> Aplikasi ini bukan kanal peringatan resmi PVMBG.</p>' +
            '<p><a href="/">Coba muat beranda</a></p>' +
            '</body></html>',
            { status: 503, headers: { 'Content-Type': 'text/html; charset=utf-8' } }
        );
    }
}

async function strategiStatis(request) {
    const cached = await caches.match(request);
    if (cached) {
        fetch(request).then((response) => simpanKeCache(request, response)).catch(() => {});
        return cached;
    }

    try {
        const response = await fetch(request);
        simpanKeCache(request, response.clone());
        return response;
    } catch (err) {
        return new Response('', { status: 504, statusText: 'Offline' });
    }
}

async function strategiApi(request) {
    try {
        const response = await fetch(request);
        simpanKeCache(request, response.clone());
        return response;
    } catch (err) {
        const cached = await caches.match(request);
        if (cached) return cached;
        return new Response(JSON.stringify({
            success: false,
            pesan: 'Offline. Data terakhir tidak tersedia di cache.',
            sumber: 'MAGMA Indonesia, PVMBG'
        }), { status: 503, headers: { 'Content-Type': 'application/json' } });
    }
}

self.addEventListener('fetch', (event) => {
    const request = event.request;

    if (request.method !== 'GET') return;

    const url = new URL(request.url);
    if (url.origin !== self.location.origin) return; // tile peta & CDN ditangani peramban

    if (request.mode === 'navigate') {
        event.respondWith(strategiNavigasi(request));
        return;
    }

    if (url.pathname.startsWith('/api/')) {
        event.respondWith(strategiApi(request));
        return;
    }

    event.respondWith(strategiStatis(request));
});

/* ---------------- Web Push ---------------- */

self.addEventListener('push', (event) => {
    let payload = {};

    try {
        payload = event.data ? event.data.json() : {};
    } catch (err) {
        payload = { body: event.data ? event.data.text() : '' };
    }

    const judul = payload.title || 'MAGMA Command';
    const opsi = {
        body: payload.body || 'Ada pembaruan informasi gunung api dari MAGMA Indonesia, PVMBG.',
        icon: payload.icon || '/icon-192.svg',
        badge: payload.badge || '/icon-192.svg',
        tag: payload.tag || 'magma-pembaruan',
        renotify: true,
        data: Object.assign({
            url: '/',
            sumber: 'MAGMA Indonesia, PVMBG',
            waktu: new Date().toISOString()
        }, payload.data || {}),
        actions: [
            { action: 'buka', title: 'Buka aplikasi' },
            { action: 'tutup', title: 'Tutup' }
        ]
    };

    event.waitUntil(self.registration.showNotification(judul, opsi));
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();

    if (event.action === 'tutup') return;

    const data = event.notification.data || {};
    const tujuan = new URL(data.url || '/', self.location.origin).href;

    event.waitUntil(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((daftar) => {
            for (const klien of daftar) {
                if (klien.url === tujuan && 'focus' in klien) {
                    return klien.focus();
                }
            }
            if (self.clients.openWindow) {
                return self.clients.openWindow(tujuan);
            }
        })
    );
});

/* ---------------- Pesan dari halaman ---------------- */

self.addEventListener('message', (event) => {
    if (!event.data) return;

    if (event.data.tipe === 'BERSIHKAN_CACHE') {
        event.waitUntil(
            caches.delete(KUNCI_CACHE_RUNTIME)
                .then(() => {
                    if (event.source && event.source.postMessage) {
                        event.source.postMessage({ tipe: 'CACHE_DIBERSIHKAN' });
                    }
                })
        );
    }

    if (event.data.tipe === 'LEWATI_TUNGGU') {
        self.skipWaiting();
    }
});
