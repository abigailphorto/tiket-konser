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
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#ffffff">
    <title><?= esc($judul !== '' ? $judul . ' · Tiket Konser' : 'Tiket Konser') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="/assets/css/app.css" rel="stylesheet">
    <?= $this->renderSection('head') ?>
</head>
<body class="d-flex flex-column min-vh-100">
    <a class="skip-link" href="#konten">Lewati ke konten utama</a>

    <header class="site-header">
        <nav class="navbar navbar-expand-md" aria-label="Navigasi utama">
            <div class="container">
                <a class="brand" href="/">
                    <span class="brand-mark"><?= ikon('ticket', 20) ?></span>
                    Tiket Konser
                </a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuUtama"
                        aria-controls="menuUtama" aria-expanded="false" aria-label="Buka menu">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="menuUtama">
                    <ul class="navbar-nav me-auto ms-md-3 mt-3 mt-md-0">
                        <li class="nav-item"><a class="nav-link <?= $aktifEvt ? 'active' : '' ?>" href="/" <?= $aktifEvt ? 'aria-current="page"' : '' ?>>Event</a></li>
                        <li class="nav-item"><a class="nav-link <?= $aktifTkt ? 'active' : '' ?>" href="/tiket-saya" <?= $aktifTkt ? 'aria-current="page"' : '' ?>>Tiket Saya</a></li>
                    </ul>
                    <div class="d-flex flex-column flex-md-row align-items-md-center gap-3 py-3 py-md-0">
                        <?php if ($loggedIn): ?>
                            <span class="user-chip"><span class="avatar" aria-hidden="true"><?= esc($inisial) ?></span><?= esc($nama) ?></span>
                            <form method="post" action="/keluar" class="m-0">
                                <button class="btn btn-sm btn-light-ghost">Keluar</button>
                            </form>
                        <?php else: ?>
                            <a class="btn btn-sm btn-light" href="/masuk">Masuk</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </nav>
    </header>

    <main id="konten" class="flex-grow-1" tabindex="-1">
        <?= $this->renderSection('content') ?>
    </main>

    <footer class="site-footer">
        <div class="container d-flex flex-column flex-sm-row justify-content-between gap-2">
            <span>&copy; <?= date('Y') ?> Tiket Konser. Beli tiket resmi, aman, dan mudah.</span>
            <span><a href="/">Semua event</a> &middot; <a href="/tiket-saya">Tiket Saya</a></span>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" defer></script>
    <?= $this->renderSection('scripts') ?>
</body>
</html>
