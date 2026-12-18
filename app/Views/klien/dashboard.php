<?php helper(['url', 'tampilan']); ?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#1a1a1a">
    <title><?= esc($event['name']) ?> · Pantauan langsung</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="/assets/css/app.css" rel="stylesheet">
</head>
<body class="d-flex flex-column min-vh-100">
    <a class="skip-link" href="#konten">Lewati ke konten utama</a>

    <header class="admin-header mb-4">
        <div class="container py-2 d-flex justify-content-between align-items-center gap-3">
            <span class="brand">
                <span class="brand-mark"><?= ikon('ticket', 20) ?></span>
                Pantauan Event
            </span>
            <span class="admin-tag">Hanya lihat</span>
        </div>
    </header>

    <main id="konten" class="container pb-5 flex-grow-1" tabindex="-1">
        <div id="live" data-url="<?= esc($dataUrl, 'attr') ?>" data-interval="10">
            <div class="live-top">
                <div>
                    <p class="text-muted small mb-1">Disiapkan untuk <strong><?= esc($link['label']) ?></strong></p>
                    <h1 class="h3 mb-1"><?= esc($event['name']) ?></h1>
                    <p class="text-muted mb-0"><?= esc($event['venue']) ?>, <?= esc($event['city'] ?? '') ?> &middot; <?= esc(tgl_id($event['starts_at'])) ?></p>
                </div>
                <div class="live-tools">
                    <span class="live-pill" id="live-status" data-state="wait"><span class="dot" aria-hidden="true"></span><span id="live-status-text">Memuat…</span></span>
                    <button type="button" class="btn btn-outline-secondary btn-sm" id="btn-full">Layar penuh</button>
                </div>
            </div>

            <?= $this->include('partials/live_board') ?>

            <noscript><div class="alert alert-warning mt-3">Aktifkan JavaScript supaya angka diperbarui otomatis.</div></noscript>
        </div>
    </main>

    <footer class="site-footer mt-5">
        <div class="container small">Data diperbarui otomatis. Halaman ini hanya untuk dilihat dan tidak bisa mengubah apa pun.</div>
    </footer>

    <script src="/assets/js/live.js" defer></script>
</body>
</html>
