<?= $this->extend('layouts/buyer') ?>

<?= $this->section('title') ?>Tiket Saya<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
helper('tampilan');
$aktifTotal = 0;
foreach ($groups as $g) {
    $aktifTotal += $g['aktif'];
}
?>

<div class="page-head">
    <div class="container">
        <h1>Tiket Saya</h1>
        <p class="text-muted mb-0">
            <?php if ($total > 0): ?>
                <?= (int) $total ?> tiket di <?= count($groups) ?> event<?= $aktifTotal > 0 ? ' · ' . $aktifTotal . ' siap dipakai' : '' ?>
            <?php else: ?>
                Tiket yang sudah kamu bayar akan muncul di sini.
            <?php endif; ?>
        </p>
    </div>
</div>

<div class="container pb-3">
    <?php if ($total === 0): ?>
        <div class="panel text-center py-5">
            <div class="text-muted mb-2"><?= ikon('ticket', 40) ?></div>
            <h2 class="h5">Belum ada tiket</h2>
            <p class="text-muted">Pesan dulu di halaman event. Setelah dibayar, tiketmu langsung muncul di sini.</p>
            <a href="/" class="btn btn-primary">Cari event</a>
        </div>
    <?php else: ?>
        <ol class="tix-steps" aria-label="Cara memakai tiket">
            <li><span>1</span> Pilih tiket, tekan <strong>Lihat e-tiket</strong></li>
            <li><span>2</span> Tekan <strong>Unduh tiket</strong> agar tersimpan di HP</li>
            <li><span>3</span> Tunjukkan QR ke petugas di gate</li>
        </ol>

        <?php if ($total > 5): ?>
            <div class="tix-search">
                <label class="visually-hidden" for="cariTiket">Cari nama pemegang tiket</label>
                <input id="cariTiket" type="search" class="form-control" placeholder="Cari nama pemegang tiket" autocomplete="off">
            </div>
            <p class="tix-empty-search" id="cariKosong" hidden>Tidak ada tiket dengan nama itu.</p>
        <?php endif; ?>
    <?php endif; ?>

    <?php foreach ($groups as $g): $ev = $g['event']; ?>
        <section class="tix-group" aria-labelledby="ev<?= (int) $ev['event_id'] ?>">
            <header class="tix-group-head">
                <span class="tix-thumb poster <?= poster_kelas((string) $ev['event_name']) ?>" aria-hidden="true"><?= ikon('music', 22) ?></span>
                <div class="tix-group-info">
                    <h2 id="ev<?= (int) $ev['event_id'] ?>"><?= esc($ev['event_name']) ?></h2>
                    <p><?= ikon('calendar', 15) ?> <?= esc(tgl_id($ev['starts_at'])) ?></p>
                    <p><?= ikon('pin', 15) ?> <?= esc($ev['venue']) ?>, <?= esc($ev['city']) ?></p>
                </div>
                <span class="tix-count"><?= count($g['tickets']) ?> tiket</span>
            </header>

            <div class="tix-list">
                <?php foreach ($g['tickets'] as $t):
                    $nama = (string) $t['holder_name'];
                ?>
                    <article class="tix-row" data-nama="<?= esc(mb_strtolower($nama), 'attr') ?>">
                        <div class="tix-row-main">
                            <p class="tix-name"><?= esc($nama) ?></p>
                            <p class="tix-meta"><span class="tix-type"><?= esc($t['type_name']) ?></span> <span>Pesanan <?= esc($t['order_code']) ?></span></p>
                        </div>
                        <?php if ($t['status'] === 'valid'): ?>
                            <span class="tix-status ok">Siap dipakai</span>
                        <?php elseif ($t['status'] === 'used'): ?>
                            <span class="tix-status used">Sudah dipakai</span>
                        <?php else: ?>
                            <span class="tix-status void">Dibatalkan</span>
                        <?php endif; ?>
                        <a class="btn <?= $t['status'] === 'valid' ? 'btn-primary' : 'btn-outline-secondary' ?> tix-open" href="/tiket-saya/<?= (int) $t['id'] ?>">
                            Lihat e-tiket<span class="visually-hidden"> atas nama <?= esc($nama) ?></span> <?= ikon('arrow', 16) ?>
                        </a>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endforeach; ?>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    (function () {
        var input = document.getElementById('cariTiket');
        if (!input) { return; }
        var kosong = document.getElementById('cariKosong');
        input.addEventListener('input', function () {
            var q = input.value.trim().toLowerCase();
            var ada = 0;
            document.querySelectorAll('.tix-group').forEach(function (g) {
                var lihat = 0;
                g.querySelectorAll('.tix-row').forEach(function (r) {
                    var cocok = q === '' || r.dataset.nama.indexOf(q) !== -1;
                    r.hidden = !cocok;
                    if (cocok) { lihat++; }
                });
                g.hidden = lihat === 0;
                ada += lihat;
            });
            kosong.hidden = ada > 0;
        });
    })();
</script>
<?= $this->endSection() ?>
