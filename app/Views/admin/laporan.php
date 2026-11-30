<?= $this->extend('layouts/admin') ?>

<?= $this->section('title') ?>Laporan: <?= esc($event['name']) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
helper('tampilan');
$eid     = (int) $event['id'];
$totKuota   = array_sum(array_column($types, 'quota'));
$totTerjual = array_sum(array_column($types, 'terjual'));
$totMasuk   = array_sum(array_column($types, 'masuk'));
$totUang    = array_sum(array_column($types, 'pendapatan'));
$maksJam    = $hours ? max(array_column($hours, 'jumlah')) : 0;
$pct = fn ($a, $b) => $b > 0 ? round($a / $b * 100) : 0;
?>
<div class="d-flex flex-wrap justify-content-end align-items-center gap-2 mb-3 no-print">
    <div class="d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-primary" onclick="window.print()">Cetak / simpan PDF</button>
        <div class="dropdown">
            <button class="btn btn-outline-primary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">Ekspor CSV</button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item" href="/admin/events/<?= $eid ?>/ekspor/tiket">Daftar tiket</a></li>
                <li><a class="dropdown-item" href="/admin/events/<?= $eid ?>/ekspor/scan">Riwayat scan</a></li>
                <li><a class="dropdown-item" href="/admin/events/<?= $eid ?>/ekspor/pesanan">Daftar pesanan</a></li>
            </ul>
        </div>
    </div>
</div>

<article class="report">
    <p class="text-muted small mb-1">Laporan event</p>
    <h1><?= esc($event['name']) ?></h1>
    <p class="text-muted mb-0">
        <?= esc($event['venue']) ?>, <?= esc($event['city'] ?? '') ?> &middot; <?= esc(tgl_id($event['starts_at'])) ?>
    </p>
    <p class="text-muted small">Dibuat pada <?= esc(tgl_id(date('Y-m-d H:i:s'))) ?></p>

    <p class="lead-sum">
        <?php if ($summary['terjual'] > 0): ?>
            Dari <strong><?= number_format($summary['terjual'], 0, ',', '.') ?> tiket</strong> terjual,
            <strong><?= number_format($summary['masuk'], 0, ',', '.') ?></strong> pengunjung
            (<strong><?= str_replace('.', ',', (string) $summary['persen']) ?>%</strong>) sudah masuk.
            Pendapatan tercatat <strong><?= rupiah($summary['pendapatan']) ?></strong>.
        <?php else: ?>
            Belum ada tiket yang terjual untuk event ini.
        <?php endif; ?>
    </p>

    <div class="report-kpi">
        <div class="kpi"><span>Tiket terjual</span><strong><?= number_format($summary['terjual'], 0, ',', '.') ?></strong></div>
        <div class="kpi"><span>Sudah masuk</span><strong><?= number_format($summary['masuk'], 0, ',', '.') ?></strong></div>
        <div class="kpi"><span>Pendapatan</span><strong><?= rupiah($summary['pendapatan']) ?></strong></div>
        <div class="kpi"><span>Scan ditolak</span><strong><?= number_format($summary['ditolak'], 0, ',', '.') ?></strong></div>
    </div>

    <h2>Penjualan per kategori</h2>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Kategori</th><th class="num">Harga</th><th class="num">Kuota</th>
                    <th class="num">Terjual</th><th class="num">Terjual %</th><th class="num">Masuk</th><th class="num">Pendapatan</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($types as $t): ?>
                <tr>
                    <td><?= esc($t['name']) ?></td>
                    <td class="num"><?= rupiah($t['price']) ?></td>
                    <td class="num"><?= $t['quota'] ?></td>
                    <td class="num"><?= $t['terjual'] ?></td>
                    <td class="num"><?= $pct($t['terjual'], $t['quota']) ?>%</td>
                    <td class="num"><?= $t['masuk'] ?></td>
                    <td class="num"><?= rupiah($t['pendapatan']) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($types)): ?><tr><td colspan="7" class="text-muted">Belum ada kategori tiket.</td></tr><?php endif; ?>
            </tbody>
            <?php if ($types): ?>
            <tfoot>
                <tr>
                    <td>Total</td><td></td><td class="num"><?= $totKuota ?></td><td class="num"><?= $totTerjual ?></td>
                    <td class="num"><?= $pct($totTerjual, $totKuota) ?>%</td><td class="num"><?= $totMasuk ?></td><td class="num"><?= rupiah($totUang) ?></td>
                </tr>
            </tfoot>
            <?php endif; ?>
        </table>
    </div>

    <h2>Penjualan per hari</h2>
    <div class="table-responsive">
        <table>
            <thead><tr><th>Tanggal</th><th class="num">Pesanan</th><th class="num">Tiket</th><th class="num">Pendapatan</th></tr></thead>
            <tbody>
            <?php foreach ($sales as $s): ?>
                <tr>
                    <td><?= esc(tgl_id($s['tgl'], false)) ?></td>
                    <td class="num"><?= $s['pesanan'] ?></td>
                    <td class="num"><?= $s['tiket'] ?></td>
                    <td class="num"><?= rupiah($s['pendapatan']) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($sales)): ?><tr><td colspan="4" class="text-muted">Belum ada pembayaran.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>

    <h2>Kehadiran per jam</h2>
    <div class="table-responsive">
        <table>
            <thead><tr><th>Jam</th><th>Grafik</th><th class="num">Masuk</th></tr></thead>
            <tbody>
            <?php foreach ($hours as $h): ?>
                <tr>
                    <td><?= esc($h['label']) ?></td>
                    <td><span class="mini-bar"><i style="width: <?= $maksJam > 0 ? round($h['jumlah'] / $maksJam * 100) : 0 ?>%"></i></span></td>
                    <td class="num"><?= $h['jumlah'] ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($hours)): ?><tr><td colspan="3" class="text-muted">Belum ada pengunjung yang masuk.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>

    <h2>Kehadiran per gate</h2>
    <div class="table-responsive">
        <table>
            <thead><tr><th>Gate</th><th class="num">Masuk</th></tr></thead>
            <tbody>
            <?php foreach ($gates as $g): ?>
                <tr><td><?= esc($g['gate']) ?></td><td class="num"><?= $g['jumlah'] ?></td></tr>
            <?php endforeach; ?>
            <?php if (empty($gates)): ?><tr><td colspan="2" class="text-muted">Belum ada data gate.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($rejected): ?>
        <h2>Scan yang ditolak</h2>
        <div class="table-responsive">
            <table>
                <thead><tr><th>Alasan</th><th class="num">Jumlah</th></tr></thead>
                <tbody>
                <?php foreach ($rejected as $r): ?>
                    <tr><td><?= esc($r['label']) ?></td><td class="num"><?= $r['jumlah'] ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <p class="report-foot">
        Angka diambil langsung dari sistem tiket pada saat laporan dibuat. "Terjual" menghitung tiket yang sudah dibayar dan belum dibatalkan;
        "Masuk" menghitung tiket yang sudah dipindai di pintu masuk.
    </p>
</article>
<?= $this->endSection() ?>
