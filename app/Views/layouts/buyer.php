<?php
helper(['url', 'tampilan']);

$path     = '/' . trim(uri_string(), '/');
$loggedIn = (bool) session('user_id');
$nama     = (string) (session('user_name') ?? '');
$inisial  = $nama !== '' ? mb_strtoupper(mb_substr($nama, 0, 1)) : '?';
$aktifEvt = $path === '/' || strpos($path, '/events') === 0;
$aktifTkt = strpos($path, '/tiket-saya') === 0;

ob_start();
echo $this->renderSection('title');
$judul = trim(strip_tags(ob_get_clean()));

// Halaman yang punya bar bawah sendiri (mis. detail event) menyembunyikan tab bawah
ob_start();
echo $this->renderSection('tanpaTab');
$tanpaTab = trim(ob_get_clean()) !== '';
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0d0d0d">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="Tiket Konser">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" href="/icons/ikon-192.png" type="image/png">
    <link rel="apple-touch-icon" href="/icons/ikon-192.png">
    <title><?= esc($judul !== '' ? $judul . ' · Tiket Konser' : 'Tiket Konser') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Unbounded:wght@600;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="/assets/css/app.css" rel="stylesheet">
    <link href="/assets/css/pembeli.css" rel="stylesheet">
    <?= $this->renderSection('head') ?>
</head>
<body class="pb d-flex flex-column min-vh-100 <?= $tanpaTab ? 'tanpa-tab' : '' ?>">
    <a class="skip-link" href="#konten">Lewati ke konten utama</a>

    <header class="pb-header">
        <div class="pb-bar">
            <a class="pb-brand" href="/">
                <span class="pb-mark"><?= ikon('ticket', 20) ?></span>
                Tiket Konser
            </a>

            <nav class="pb-nav" aria-label="Navigasi utama">
                <a href="/" class="<?= $aktifEvt ? 'on' : '' ?>" <?= $aktifEvt ? 'aria-current="page"' : '' ?>>Event</a>
                <a href="/tiket-saya" class="<?= $aktifTkt ? 'on' : '' ?>" <?= $aktifTkt ? 'aria-current="page"' : '' ?>>Tiket Saya</a>
            </nav>

            <div class="pb-user">
                <?php if ($loggedIn): ?>
                    <span class="pb-userchip"><span class="pb-avatar" aria-hidden="true"><?= esc($inisial) ?></span><?= esc($nama) ?></span>
                    <form method="post" action="/keluar" class="m-0 pb-keluar">
                        <button class="pb-btn garis kecil">Keluar</button>
                    </form>
                    <button type="button" class="pb-avatar tombol" data-bs-toggle="offcanvas" data-bs-target="#akunSheet"
                            aria-controls="akunSheet" aria-label="Akun saya"><?= esc($inisial) ?></button>
                <?php else: ?>
                    <a class="pb-btn kecil" href="/masuk">Masuk</a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <main id="konten" class="flex-grow-1" tabindex="-1">
        <?= $this->renderSection('content') ?>
    </main>

    <footer class="pb-footer">
        <div class="pb-footer-in">
            <span>&copy; <?= date('Y') ?> Tiket Konser. Beli tiket resmi, aman, dan mudah.</span>
            <span><a href="/">Semua event</a><a href="/tiket-saya">Tiket Saya</a></span>
        </div>
    </footer>

    <!-- Tab bawah (hanya di HP) -->
    <nav class="pb-tabbar" aria-label="Menu utama">
        <a class="pb-tab <?= $aktifEvt ? 'on' : '' ?>" href="/" <?= $aktifEvt ? 'aria-current="page"' : '' ?>><?= ikon('home', 24) ?>Event</a>
        <a class="pb-tab <?= $aktifTkt ? 'on' : '' ?>" href="/tiket-saya" <?= $aktifTkt ? 'aria-current="page"' : '' ?>><?= ikon('ticket', 24) ?>Tiket Saya</a>
        <?php if ($loggedIn): ?>
            <button type="button" class="pb-tab" data-bs-toggle="offcanvas" data-bs-target="#akunSheet" aria-controls="akunSheet"><?= ikon('user', 24) ?>Akun</button>
        <?php else: ?>
            <a class="pb-tab" href="/masuk"><?= ikon('user', 24) ?>Masuk</a>
        <?php endif; ?>
    </nav>

    <?php if ($loggedIn): ?>
        <div class="offcanvas offcanvas-bottom pb-offcanvas" tabindex="-1" id="akunSheet" aria-labelledby="akunJudul">
            <div class="offcanvas-header">
                <h2 class="offcanvas-title h6 m-0" id="akunJudul">Akun saya</h2>
                <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
            </div>
            <div class="offcanvas-body pt-0">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <span class="pb-avatar" aria-hidden="true"><?= esc($inisial) ?></span>
                    <div class="fw-bold"><?= esc($nama) ?></div>
                </div>
                <form method="post" action="/keluar" class="m-0">
                    <button class="pb-btn gelap besar">Keluar</button>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" defer></script>
    <script>
        // PWA: daftarkan service worker supaya situs bisa dipasang ke layar utama
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function () {
                navigator.serviceWorker.register('/sw.js').catch(function () {});
            });
        }
    </script>
    <?= $this->renderSection('scripts') ?>
</body>
</html>
