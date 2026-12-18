/* Service worker Tiket Konser.
 * Tujuan: situs bisa dipasang ke layar utama dan CSS/gambar statis tetap tampil saat sinyal buruk.
 * Halaman (HTML) SELALU diambil dari server, karena isinya (stok tiket, status
 * tiket, login) harus selalu terbaru dan tidak boleh basi. Kalau offline, yang
 * tampil hanyalah halaman pemberitahuan sederhana, bukan data lama. */
const VERSI = 'tiket-konser-v3';
const STATIS = ['/assets/css/app.css', '/assets/css/pembeli.css', '/icons/ikon-192.png', '/icons/ikon-512.png'];

const HALAMAN_OFFLINE = '<!doctype html><html lang="id"><head><meta charset="utf-8">' +
  '<meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#0d0d0d"><title>Tidak ada koneksi</title>' +
  '<style>*{box-sizing:border-box}body{margin:0;min-height:100vh;display:grid;place-items:center;background:#0d0d0d;color:#fff;font-family:system-ui,-apple-system,"Segoe UI",sans-serif;text-align:center;padding:24px 20px}' +
  'main{width:100%;max-width:400px}.i{width:64px;height:64px;margin:0 auto 1.1rem;border-radius:50%;background:#1c1c1c;border:1.5px solid #3a3a3a;display:grid;place-items:center}' +
  'h1{font-size:1.6rem;margin:0 0 .6rem;line-height:1.25}p{color:#c9c9c9;line-height:1.6;margin:0 auto 1.5rem;max-width:340px}' +
  'button{min-height:52px;padding:0 2rem;background:#d9480f;color:#fff;border:0;border-radius:999px;font-weight:800;font-size:1rem;cursor:pointer}</style></head>' +
  '<body><main><div class="i"><svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="#f58a4b" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 8.8a15 15 0 0 1 20 0M5 12.5a10 10 0 0 1 14 0M8.5 16a5 5 0 0 1 7 0"/><path d="M12 20h.01"/></svg></div>' +
  '<h1>Tidak ada koneksi internet</h1><p>Sambungkan internet lalu coba lagi. Tiket dan stok selalu ditampilkan langsung dari server, jadi datanya tidak pernah basi.</p>' +
  '<button onclick="location.reload()">Coba lagi</button></main></body></html>';

self.addEventListener('install', (e) => {
  e.waitUntil(caches.open(VERSI).then((c) => c.addAll(STATIS)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (e) => {
  e.waitUntil(
    caches.keys()
      .then((ks) => Promise.all(ks.filter((k) => k !== VERSI).map((k) => caches.delete(k))))
      .then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', (e) => {
  const req = e.request;
  if (req.method !== 'GET') return;
  const url = new URL(req.url);
  if (url.origin !== location.origin) return;

  // Halaman: jaringan dulu, tidak pernah dari cache
  if (req.mode === 'navigate') {
    e.respondWith(
      fetch(req).catch(() => new Response(HALAMAN_OFFLINE, { headers: { 'Content-Type': 'text/html; charset=utf-8' } }))
    );
    return;
  }

  // Berkas statis (css, ikon, poster): jaringan dulu supaya perubahan langsung terlihat,
  // cache hanya dipakai kalau jaringan gagal
  if (url.pathname.startsWith('/assets/') || url.pathname.startsWith('/icons/') || url.pathname.startsWith('/uploads/posters/')) {
    e.respondWith(
      fetch(req)
        .then((res) => {
          if (res && res.ok) {
            const salinan = res.clone();
            caches.open(VERSI).then((c) => c.put(req, salinan));
          }
          return res;
        })
        .catch(() => caches.match(req))
    );
  }
});
