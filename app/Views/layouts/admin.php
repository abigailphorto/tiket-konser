<?php
helper(['url', 'tampilan']);

$path = '/' . trim(uri_string(), '/');
$sw   = static fn (string $awal) => strpos($path, $awal) === 0;

// Judul halaman (dari section "title", atau $title, atau default)
ob_start();
echo $this->renderSection('title');
$judul = trim(strip_tags(ob_get_clean()));
if ($judul === '') {
    $judul = (string) ($title ?? 'Admin EO');
}

// Konteks event: aktif kalau URL berada di /admin/events/{id}
$ctx = null;
if (preg_match('#^/admin/events/(\d+)(?:/([a-z]+))?(?:/(\d+))?#', $path, $m)) {
    $eid  = (int) $m[1];
    $nama = (isset($event) && is_array($event) && (int) ($event['id'] ?? 0) === $eid) ? (string) $event['name'] : 'Event #' . $eid;
    $stat = (isset($event) && is_array($event) && (int) ($event['id'] ?? 0) === $eid) ? (string) ($event['status'] ?? '') : '';
    $ctx  = ['id' => $eid, 'nama' => $nama, 'status' => $stat, 'sub' => $m[2] ?? '', 'detail' => $m[3] ?? ''];
}

$subLabel = ['live' => 'Dashboard live', 'laporan' => 'Laporan', 'tiket' => 'Daftar tiket', 'bagikan' => 'Bagikan ke klien', 'kategori' => 'Kategori tiket', 'edit' => 'Edit event'];

// Breadcrumb
$crumbs = [['Admin', '/admin']];
if ($ctx !== null) {
    $crumbs[] = [$ctx['nama'], '/admin/events/' . $ctx['id']];
    if ($ctx['sub'] !== '' && isset($subLabel[$ctx['sub']])) {
        $dalam = $ctx['detail'] !== '';   // halaman detail di bawah sub-menu (mis. satu tiket)
        $crumbs[] = [$subLabel[$ctx['sub']], $dalam ? '/admin/events/' . $ctx['id'] . '/' . $ctx['sub'] : null];
        if ($dalam && isset($t) && is_array($t) && isset($t['holder_name'])) {
            $crumbs[] = [(string) $t['holder_name'], null];
        }
    }
} elseif ($path === '/admin/events/baru') {
    $crumbs[] = ['Buat event', null];
} elseif ($sw('/admin/petugas')) {
    $dalamP = preg_match('#^/admin/petugas/\d+#', $path) === 1;
    $crumbs[] = ['Petugas gate', $dalamP ? '/admin/petugas' : null];
    if ($dalamP && isset($staff) && is_array($staff) && isset($staff['name'])) {
        $crumbs[] = [(string) $staff['name'], null];
    }
} elseif ($sw('/admin/aplikasi')) {
    $crumbs[] = ['Sambung aplikasi', null];
} else {
    $crumbs[] = ['Dashboard', null];
}

$namaAdmin = (string) (session('admin_name') ?? 'Admin');
$inisial   = mb_strtoupper(mb_substr($namaAdmin, 0, 1));

// Satu item menu sidebar
$item = static function (string $href, string $ikonNama, string $teks, bool $aktif, string $extra = '') {
    return '<a class="side-link' . ($aktif ? ' active' : '') . '" href="' . $href . '"' . ($aktif ? ' aria-current="page"' : '') . '>'
        . ikon($ikonNama, 19) . '<span>' . esc($teks) . '</span>' . $extra . '</a>';
};
?>
<!doctype html>
<html lang="id" class="admin-html">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title><?= esc($judul) ?> · Admin EO</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="/assets/css/app.css" rel="stylesheet">
    <?= $this->renderSection('head') ?>
</head>
<body class="admin-body">
    <a class="skip-link" href="#konten">Lewati ke konten utama</a>

    <div class="admin-shell">
        <div class="sidebar-col">
            <aside class="sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="sidebar" aria-label="Menu admin">
                <div class="offcanvas-header d-lg-none">
                    <span class="side-brand-text">Menu</span>
                    <button type="button" class="btn-side-close" data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="Tutup menu"><?= ikon('close', 20) ?></button>
                </div>
                <div class="offcanvas-body sidebar-inner">
                    <a class="side-brand" href="/admin">
                        <span class="brand-mark"><?= ikon('ticket', 20) ?></span>
                        <span><span class="side-brand-text">Tiket Konser</span><small>Admin EO</small></span>
                    </a>

                    <nav class="side-nav" aria-label="Menu utama">
                        <p class="side-section">Menu</p>
                        <?= $item('/admin', 'grid', 'Dashboard', $path === '/admin') ?>
                        <?= $item('/admin/events/baru', 'plus', 'Buat event', $path === '/admin/events/baru') ?>
                        <?= $item('/admin/petugas', 'users', 'Petugas gate', $sw('/admin/petugas')) ?>
                        <?= $item('/admin/aplikasi', 'phone', 'Sambung aplikasi', $sw('/admin/aplikasi')) ?>
                    </nav>

                    <?php if ($ctx !== null): ?>
                        <?php $b = '/admin/events/' . $ctx['id']; ?>
                        <nav class="side-nav" aria-label="Menu event ini">
                            <p class="side-section">Event ini</p>
                            <div class="side-event" title="<?= esc($ctx['nama'], 'attr') ?>">
                                <strong><?= esc($ctx['nama']) ?></strong>
                                <?php if ($ctx['status'] === 'published'): ?>
                                    <span class="side-badge ok">Terbit</span>
                                <?php elseif ($ctx['status'] !== ''): ?>
                                    <span class="side-badge"><?= esc(ucfirst($ctx['status'])) ?></span>
                                <?php endif; ?>
                            </div>
                            <?= $item($b, 'eye', 'Ringkasan', $path === $b) ?>
                            <?= $item($b . '/live', 'live', 'Dashboard live', $sw($b . '/live'), '<i class="live-dot" aria-hidden="true"></i>') ?>
                            <?= $item($b . '/laporan', 'chart', 'Laporan', $sw($b . '/laporan')) ?>
                            <?= $item($b . '/tiket', 'ticket', 'Daftar tiket', $sw($b . '/tiket')) ?>
                            <?= $item($b . '/kategori', 'tag', 'Kategori tiket', $sw($b . '/kategori')) ?>
                            <?= $item($b . '/bagikan', 'share', 'Bagikan ke klien', $sw($b . '/bagikan')) ?>
                            <?= $item($b . '/edit', 'edit', 'Edit event', $sw($b . '/edit')) ?>
                        </nav>
                    <?php endif; ?>

                    <div class="side-bottom">
                        <a class="side-link" href="/" target="_blank" rel="noopener"><?= ikon('external', 19) ?><span>Lihat situs</span></a>
                        <div class="side-user">
                            <span class="avatar" aria-hidden="true"><?= esc($inisial) ?></span>
                            <span class="side-user-text"><strong><?= esc($namaAdmin) ?></strong><small>Administrator</small></span>
                            <form method="post" action="/admin/logout" class="m-0">
                                <button class="btn-side-logout" title="Keluar" aria-label="Keluar"><?= ikon('logout', 19) ?></button>
                            </form>
                        </div>
                    </div>
                </div>
            </aside>
        </div>

        <div class="admin-content">
            <header class="topbar">
                <button type="button" class="btn-menu d-lg-none" data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-controls="sidebar" aria-label="Buka menu"><?= ikon('menu', 22) ?></button>
                <nav aria-label="Breadcrumb" class="crumbs">
                    <ol>
                        <?php foreach ($crumbs as $i => [$teks, $href]): ?>
                            <li<?= $href === null ? ' aria-current="page"' : '' ?>>
                                <?php if ($href !== null && $i < count($crumbs) - 1): ?><a href="<?= $href ?>"><?= esc($teks) ?></a><?php else: ?><?= esc($teks) ?><?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                </nav>
            </header>

            <main id="konten" class="admin-main" tabindex="-1">
                <div class="admin-page">
                    <?= $this->renderSection('content') ?>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" defer></script>
    <script src="/assets/js/tabel.js" defer></script>
    <?= $this->renderSection('scripts') ?>
</body>
</html>
