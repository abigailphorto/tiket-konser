<?= $this->extend('layouts/admin') ?>

<?= $this->section('title') ?>Bagikan ke klien<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
helper(['url', 'tampilan']);
$eid = (int) $event['id'];
?>
<header class="page-top">
    <div>
        <h1 class="page-title">Bagikan ke klien</h1>
        <p class="page-sub">Klien bisa memantau penjualan dan check-in lewat satu tautan, tanpa akun dan tanpa bisa mengubah apa pun. Tautan bisa dicabut kapan saja.</p>
    </div>
</header>

<?php if (session('success')): ?><div class="alert alert-success" role="status"><?= esc(session('success')) ?></div><?php endif; ?>
<?php if (session('error')): ?><div class="alert alert-danger" role="alert"><?= esc(session('error')) ?></div><?php endif; ?>

<?php if (! $siap): ?>
    <div class="alert alert-warning" role="alert">
        <strong>Satu langkah lagi.</strong> Fitur ini butuh tabel baru di database. Buka file
        <code>share_links.sql</code> di folder project, lalu jalankan isinya sekali di phpMyAdmin atau HeidiSQL
        (pilih database tiket-konser). Setelah itu muat ulang halaman ini.
    </div>
<?php else: ?>
    <form method="post" action="/admin/events/<?= $eid ?>/bagikan" class="panel mb-4" style="max-width: 720px;">
        <?= csrf_field() ?>
        <h2 class="h6">Buat tautan baru</h2>
        <div class="mb-3">
            <label class="form-label" for="label">Untuk siapa tautan ini?</label>
            <input id="label" name="label" class="form-control" maxlength="100" required placeholder="Contoh: PT Sinar Mulia (klien)">
        </div>
        <fieldset class="mb-3">
            <legend class="form-label fs-6">Yang boleh dilihat klien</legend>
            <div class="form-check mb-1">
                <input class="form-check-input" type="checkbox" name="show_revenue" value="1" id="rev">
                <label class="form-check-label" for="rev">Pendapatan dan jumlah pesanan menunggu bayar</label>
            </div>
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="show_names" value="1" id="nm">
                <label class="form-check-label" for="nm">Nama lengkap pengunjung <span class="text-muted">(jika tidak dicentang, tampil sebagai inisial)</span></label>
            </div>
        </fieldset>
        <button class="btn btn-primary">Buat tautan</button>
    </form>

    <h2 class="h5 mb-3">Tautan aktif dan riwayat</h2>
    <div class="table-responsive bg-white shadow-sm rounded">
        <table class="table align-middle mb-0">
            <thead class="table-light">
                <tr><th>Untuk</th><th>Tautan</th><th>Izin</th><th>Terakhir dibuka</th><th></th></tr>
            </thead>
            <tbody>
            <?php foreach ($links as $l): ?>
                <?php $url = base_url('klien/' . $l['token']); $aktif = empty($l['revoked_at']); ?>
                <tr>
                    <td><strong><?= esc($l['label']) ?></strong><br><small class="text-muted">Dibuat <?= esc(tgl_id($l['created_at'], true, false)) ?></small></td>
                    <td style="min-width: 280px;">
                        <?php if ($aktif): ?>
                            <div class="copy-row">
                                <input class="form-control form-control-sm" readonly value="<?= esc($url, 'attr') ?>" id="u<?= (int) $l['id'] ?>" aria-label="Tautan untuk <?= esc($l['label'], 'attr') ?>">
                                <button type="button" class="btn btn-sm btn-outline-primary" data-salin="u<?= (int) $l['id'] ?>">Salin</button>
                            </div>
                        <?php else: ?>
                            <span class="badge text-bg-secondary">Dicabut</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <small>
                            <?= (int) $l['show_revenue'] === 1 ? 'Pendapatan' : 'Tanpa pendapatan' ?><br>
                            <?= (int) $l['show_names'] === 1 ? 'Nama lengkap' : 'Nama inisial' ?>
                        </small>
                    </td>
                    <td><small><?= $l['last_viewed_at'] ? esc(tgl_id($l['last_viewed_at'], true, false)) : 'Belum pernah' ?></small></td>
                    <td class="text-end">
                        <?php if ($aktif): ?>
                            <form method="post" action="/admin/bagikan/<?= (int) $l['id'] ?>/cabut" onsubmit="return confirm('Cabut tautan ini? Klien tidak akan bisa membukanya lagi.');">
                                <?= csrf_field() ?>
                                <button class="btn btn-sm btn-outline-danger">Cabut</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($links)): ?><tr><td colspan="5" class="text-muted">Belum ada tautan untuk event ini.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    document.querySelectorAll('[data-salin]').forEach(function (b) {
        b.addEventListener('click', function () {
            var input = document.getElementById(b.dataset.salin);
            input.select();
            var selesai = function () { b.textContent = 'Tersalin'; setTimeout(function () { b.textContent = 'Salin'; }, 1800); };
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(input.value).then(selesai);
            } else {
                document.execCommand('copy'); selesai();
            }
        });
    });
</script>
<?= $this->endSection() ?>
