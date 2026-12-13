<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>@yield('title', 'MAGMA Command - Kesiapsiagaan Gunung Api')</title>
    <meta name="description" content="Sistem Web & PWA Kesiapsiagaan Masyarakat di Wilayah Berisiko Gunung Api - MAGMA Indonesia, PVMBG">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    
    <!-- PWA Manifest -->
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#dc2626">
    
    <!-- Apple iOS PWA support -->
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="apple-touch-icon" href="/icon-192.svg">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="MAGMA Command">
    
    <!-- Tailwind CSS (via CDN for demo; production should use compiled) -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    
    <!-- Leaflet.js -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    
    <style>
        [x-cloak] { display: none !important; }
        html { -webkit-text-size-adjust: 100%; }
        body { overflow-x: hidden; }
        .leaflet-container { height: 260px; width: 100%; border-radius: 0.75rem; }
        @media (min-width: 640px) {
            .leaflet-container { height: 340px; }
        }
        .badge-level-waspada { background-color: #fbbf24; color: #78350f; }
        .badge-level-siaga { background-color: #f97316; color: #ffffff; }
        .badge-level-awas { background-color: #dc2626; color: #ffffff; }
        /* Ruang aman untuk perangkat berponi (iPhone/Android modern) */
        @supports (padding: env(safe-area-inset-bottom)) {
            body { padding-bottom: env(safe-area-inset-bottom); }
            nav.utama { padding-top: env(safe-area-inset-top); }
        }
    </style>
    
    @stack('styles')
</head>
<body class="bg-gray-50 text-gray-900 font-sans antialiased">

    <!-- Navigation / Header -->
    <nav class="utama bg-white border-b border-gray-200 sticky top-0 z-50 shadow-sm">
        <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between gap-2 h-14 sm:h-16">
                <a href="{{ route('magma.index') }}" class="flex items-center gap-2 min-w-0">
                    <div class="w-8 h-8 shrink-0 rounded-lg bg-red-600 flex items-center justify-center text-white font-bold text-lg">🌋</div>
                    <span class="font-bold text-base sm:text-lg text-red-700 tracking-tight truncate">MAGMA Command</span>
                </a>

                <div class="hidden lg:flex items-center gap-6 text-sm text-gray-600 shrink-0">
                    <span class="flex items-center gap-1">
                        <span id="indikator-koneksi" class="w-2 h-2 rounded-full bg-green-500"></span>
                        <span id="teks-koneksi">Online</span>
                    </span>
                    <span>Sumber: MAGMA Indonesia, PVMBG</span>
                </div>

                <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                    <a href="{{ route('magma.kamus') }}" class="text-xs sm:text-sm text-gray-600 hover:text-red-600 underline whitespace-nowrap">Kamus</a>
                    <a href="{{ route('magma.tentang') }}" class="hidden sm:inline text-xs sm:text-sm text-gray-600 hover:text-red-600 underline whitespace-nowrap">Tentang</a>
                    <button id="btnAktifkanNotif" onclick="daftarPush()" class="bg-red-600 hover:bg-red-700 text-white px-2.5 sm:px-4 py-2 rounded-lg text-xs sm:text-sm font-medium transition shadow-sm whitespace-nowrap">
                        <span class="sm:hidden">Notifikasi</span>
                        <span class="hidden sm:inline">Aktifkan Notifikasi</span>
                    </button>
                </div>
            </div>
        </div>
    </nav>

    <!-- Disclaimer Banner (wajib di setiap layar) -->
    <div class="bg-amber-50 border border-amber-200 text-amber-800 px-3 sm:px-4 py-2.5 sm:py-3 text-xs sm:text-sm max-w-7xl mx-auto leading-relaxed">
        <strong class="font-semibold">Disclaimer:</strong> Aplikasi ini <b>bukan</b> kanal peringatan resmi PVMBG. Data sumber: <b>MAGMA Indonesia, PVMBG</b>. Tingkatkan kesiapsiagaan dan ikuti arahan otoritas setempat (BPBD/PVMBG).
    </div>

    <!-- In-App Alert Banner (untuk pembaruan baru saat online) -->
    @if(session('alert'))
    <div class="bg-blue-50 border border-blue-200 text-blue-800 px-4 py-3 text-sm max-w-7xl mx-auto mb-4">
        <strong class="font-semibold">Peringatan baru:</strong> {{ session('alert') }}
    </div>
    @endif

    <!-- Main Content -->
    <main class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8 py-4 sm:py-6">
        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="border-t border-gray-200 bg-white mt-12 py-8">
        <div class="max-w-7xl mx-auto px-3 sm:px-4 lg:px-8 text-center text-gray-500 text-xs sm:text-sm leading-relaxed">
            <p>
                © {{ now()->year }} MAGMA Command — Aplikasi Web & PWA Kesiapsiagaan Masyarakat.<br>
                Data kebencanaan dari <strong>MAGMA Indonesia, PVMBG</strong>. Aplikasi ini bukan kanal peringatan resmi PVMBG.<br>
                Komponen open source: Laravel, Tailwind CSS, Alpine.js, Leaflet.js, OpenStreetMap, minishlink/web-push.
            </p>
        </div>
    </footer>

    @stack('scripts')

    <script>
        // Pendaftaran Service Worker + status yang bisa dilaporkan ke pengguna
        var pendaftaranServiceWorker = null;
        var galatServiceWorker = null;

        function pastikanServiceWorker() {
            if (!('serviceWorker' in navigator)) {
                return Promise.reject(new Error('Peramban ini tidak mendukung Service Worker.'));
            }

            if (!pendaftaranServiceWorker) {
                pendaftaranServiceWorker = navigator.serviceWorker.register('/sw.js', { scope: '/' })
                    .then(function (reg) {
                        console.log('[SW] terdaftar pada scope ' + reg.scope);
                        return reg;
                    })
                    .catch(function (err) {
                        galatServiceWorker = err;
                        console.error('[SW] pendaftaran gagal:', err && err.message);
                        throw err;
                    });
            }

            return pendaftaranServiceWorker.then(function (reg) {
                if (reg.active) return reg;

                var calon = reg.installing || reg.waiting;

                if (!calon) {
                    return navigator.serviceWorker.ready;
                }

                return new Promise(function (resolve, reject) {
                    var selesai = false;

                    calon.addEventListener('statechange', function () {
                        if (selesai) return;

                        if (calon.state === 'activated') {
                            selesai = true;
                            resolve(reg);
                        }

                        if (calon.state === 'redundant') {
                            selesai = true;
                            reject(new Error('Service Worker berhenti dipasang (redundant). Periksa tab Application > Service Workers.'));
                        }
                    });
                });
            });
        }

        // Daftarkan sejak awal agar siap saat tombol notifikasi ditekan
        pastikanServiceWorker().catch(function () {});

        function daftarPush() {
            const btn = document.querySelector('button[onclick="daftarPush()"]');
            const originalText = btn.innerHTML;
            let timeoutId = null;
            let berhasilAktivasi = false;

            function resetBtn(text, cls) {
                if (timeoutId) clearTimeout(timeoutId);
                btn.innerHTML = text || originalText;
                btn.className = cls || 'bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg text-sm font-medium transition shadow-sm';
                btn.disabled = false;
            }

            function logStep(msg) {
                console.log('[Push] ' + msg);
            }

            function timeoutPromise(ms, msg) {
                return new Promise((_, reject) => {
                    setTimeout(() => reject(new Error(msg)), ms);
                });
            }

            if (!('PushManager' in window)) {
                resetBtn('Browser tidak didukung', 'bg-gray-400 text-white px-4 py-2 rounded-lg text-sm font-medium transition shadow-sm');
                btn.disabled = true;
                setTimeout(resetBtn, 3000);
                return;
            }

            const vapidKey = '{{ config('services.vapid.public_key') ?? '' }}';
            if (!vapidKey || vapidKey === 'your_vapid_public_key') {
                resetBtn('Kunci VAPID belum diatur', 'bg-orange-500 text-white px-4 py-2 rounded-lg text-sm font-medium transition shadow-sm');
                console.error('[Push] VAPID public key belum diatur di .env');
                setTimeout(resetBtn, 3000);
                return;
            }

            btn.innerHTML = 'Memproses...';
            btn.disabled = true;
            btn.className = 'bg-gray-400 text-white px-4 py-2 rounded-lg text-sm font-medium transition shadow-sm cursor-not-allowed';

            // Timeout total 15 detik
            timeoutId = setTimeout(() => {
                resetBtn('Waktu habis', 'bg-orange-500 text-white px-4 py-2 rounded-lg text-sm font-medium transition shadow-sm');
                console.error('[Push] Timeout: aktivasi notifikasi melebihi 30 detik');
            }, 30000);

            // Tunggu service worker aktif (maks 15 detik)
            Promise.race([
                pastikanServiceWorker(),
                timeoutPromise(15000, 'Service Worker tidak aktif dalam 15 detik')
            ]).then(function(reg) {
                logStep('Service Worker siap: ' + reg.scope);
                logStep('Controller: ' + (navigator.serviceWorker.controller ? navigator.serviceWorker.controller.state : 'null'));

                if (!reg.pushManager) {
                    throw new Error('PushManager tidak tersedia pada service worker');
                }

                // Subscribe push (maks 5 detik)
                return Promise.race([
                    reg.pushManager.subscribe({
                        userVisibleOnly: true,
                        applicationServerKey: urlBase64ToUint8Array(vapidKey)
                    }),
                    timeoutPromise(5000, 'Timeout: pushManager.subscribe melebihi 5 detik')
                ]);
            }).then(function(sub) {
                logStep('Push subscription berhasil: ' + sub.endpoint.substring(0, 60) + '...');

                // Ambil preferensi wilayah & posisi terakhir dari perangkat
                var kabupatenSaatIni = null;
                var kabupatenRumah = null;
                var posisiTerakhir = null;

                try {
                    kabupatenSaatIni = localStorage.getItem('magma:kabupaten_saat_ini');
                    kabupatenRumah = localStorage.getItem('magma:kabupaten_rumah');
                    posisiTerakhir = JSON.parse(localStorage.getItem('magma:posisi') || 'null');
                } catch (e) {
                    posisiTerakhir = null;
                }

                // Kirim ke server (maks 5 detik)
                return Promise.race([
                    fetch('/api/push/subscribe', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: JSON.stringify({
                            endpoint_push: sub.endpoint,
                            kunci_p256dh: btoa(String.fromCharCode.apply(null, new Uint8Array(sub.getKey('p256dh')))),
                            kunci_auth: btoa(String.fromCharCode.apply(null, new Uint8Array(sub.getKey('auth')))),
                            kabupaten_saat_ini: kabupatenSaatIni || null,
                            kabupaten_rumah: kabupatenRumah || null,
                            latitude_terakhir: posisiTerakhir ? posisiTerakhir.lat : null,
                            longitude_terakhir: posisiTerakhir ? posisiTerakhir.lng : null
                        })
                    }),
                    timeoutPromise(20000, 'Timeout: fetch ke /api/push/subscribe melebihi 20 detik')
                ]);
            }).then(function(res) {
                logStep('Server response: ' + res.status);

                return res.json().catch(function() { return {}; }).then(function(data) {
                    if (!res.ok || !data.success) {
                        var pesan = (data && data.message) ? data.message : 'Server merespons ' + res.status;
                        throw new Error(pesan);
                    }
                    return data;
                });
            }).then(function(data) {
                logStep('Server data: ' + JSON.stringify(data));
                if (data.success) {
                    berhasilAktivasi = true;
                    btn.innerHTML = 'Notifikasi Aktif';
                    btn.className = 'bg-green-600 text-white px-4 py-2 rounded-lg text-sm font-medium transition shadow-sm';
                    btn.disabled = false;
                    clearTimeout(timeoutId);

                    // Beri tahu halaman agar status di kartu notifikasi ikut diperbarui
                    window.dispatchEvent(new Event('magma-push-aktif'));
                } else {
                    throw new Error(data.message || 'Gagal dari server');
                }
            }).catch(function(err) {
                console.error('[Push] Error:', err);

                var pesan = (err && err.message) || 'unknown';
                var saran = '';

                if (/insecure|security/i.test(pesan) || !window.isSecureContext) {
                    saran = '\n\nKemungkinan penyebab: halaman dibuka di jendela privat (Firefox menonaktifkan Service Worker di mode privat) atau bukan HTTPS/localhost.';
                } else if (/timeout|tidak aktif/i.test(pesan)) {
                    saran = '\n\nCoba muat ulang halaman sekali (Ctrl+R) agar Service Worker selesai dipasang, lalu tekan tombol lagi.';
                }

                resetBtn('Gagal: ' + pesan, 'bg-red-500 text-white px-4 py-2 rounded-lg text-sm font-medium transition shadow-sm');
                alert('Gagal mengaktifkan notifikasi: ' + pesan + saran);
            }).finally(function() {
                if (berhasilAktivasi) return; // jangan kembalikan tombol bila sudah aktif
                if (!btn.disabled) return;
                setTimeout(resetBtn, 2000);
            });
        }

        function urlBase64ToUint8Array(base64String) {
            if (!base64String) throw new Error('VAPID key kosong');
            const padding = '='.repeat((4 - base64String.length % 4) % 4);
            const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
            const rawData = window.atob(base64);
            return new Uint8Array([...rawData].map(char => char.charCodeAt(0)));
        }

        // Indikator koneksi global (dipakai di bilah navigasi setiap halaman)
        (function () {
            var titik = document.getElementById('indikator-koneksi');
            var teks = document.getElementById('teks-koneksi');
            if (!titik || !teks) return;

            function perbarui() {
                var online = navigator.onLine !== false;
                titik.className = 'w-2 h-2 rounded-full ' + (online ? 'bg-green-500' : 'bg-gray-400');
                teks.textContent = online ? 'Online' : 'Offline';
            }

            perbarui();
            window.addEventListener('online', perbarui);
            window.addEventListener('offline', perbarui);
        })();
    </script>
</body>
</html>
