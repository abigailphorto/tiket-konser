<?= $this->extend('layouts/admin') ?>

<?= $this->section('title') ?>Tiket <?= esc($t['holder_name']) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
helper(['url', 'tampilan']);
$eid = (int) $event['id'];
$label = ['valid' => ['success', 'Valid'], 'used' => ['dark', 'Sudah masuk'], 'void' => ['danger', 'Dibatalkan']];
$s = $label[$t['status']] ?? ['secondary', $t['status']];
?>
<header class="page-top">
    <div>
        <h1 class="page-title"><?= esc($t['holder_name']) ?></h1>
        <p class="page-sub"><?= esc($t['type_name']) ?> · <?= esc($event['name']) ?></p>
    </div>
    <div class="page-actions"><span class="badge text-bg-<?= $s[0] ?>"><?= esc($s[1]) ?></span></div>
</header>

<div class="panel mb-4" style="max-width: 760px;">
    <dl class="row mb-0 detail-list">
        <dt class="col-sm-4">Kode pesanan</dt><dd class="col-sm-8"><code><?= esc($t['order_code']) ?></code></dd>
        <dt class="col-sm-4">Pembeli</dt><dd class="col-sm-8"><?= esc($t['pembeli'] ?? '-') ?><?php if (! empty($t['email'])): ?> <span class="text-muted">· <?= esc($t['email']) ?></span><?php endif; ?></dd>
        <dt class="col-sm-4">Dibayar</dt><dd class="col-sm-8"><?= esc(tgl_id($t['paid_at'] ?? null, true, false)) ?></dd>
        <dt class="col-sm-4">Masuk gate</dt><dd class="col-sm-8"><?= $t['status'] === 'used' ? esc(tgl_id($t['used_at'], true, false)) : '<span class="text-muted">Belum</span>' ?></dd>
        <dt class="col-sm-4">Kode tiket</dt><dd class="col-sm-8"><code><?= esc(substr((string) $t['code'], 0, 8)) ?>…</code> <small class="text-muted">(hanya 8 karakter awal, sisanya dirahasiakan)</small></dd>
    </dl>
</div>

<h2 class="h5 mb-2">Riwayat download</h2>
<?php if (! $siapUnduh): ?>
    <div class="alert alert-warning" role="alert">Tabel <code>ticket_downloads</code> belum dibuat. Jalankan <code>ticket_downloads.sql</code> sekali di database.</div>
<?php elseif ($unduhan === []): ?>
    <div class="panel text-muted mb-4">Pembeli belum pernah mengunduh QR tiket ini.</div>
<?php else: ?>
    <p class="text-muted small mb-2">Diunduh <strong><?= count($unduhan) ?>×</strong><?= count($unduhan) >= 100 ? ' (100 terbaru)' : '' ?>.</p>
    <div class="table-responsive bg-white shadow-sm rounded mb-4">
        <table class="table align-middle mb-0">
            <thead class="table-light"><tr><th scope="col">Waktu</th><th scope="col">Alamat IP</th><th scope="col">Perangkat</th></tr></thead>
            <tbody>
            <?php foreach ($unduhan as $d): ?>
                <tr>
                    <td class="text-nowrap"><?= esc(tgl_id($d['downloaded_at'], true, false)) ?></td>
                    <td><code><?= esc($d['ip_address'] ?? '-') ?></code></td>
                    <td class="small text-muted"><?= esc($d['device_info'] ?? '-') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<h2 class="h5 mb-2">Riwayat scan di gate</h2>
<?php if ($scan === []): ?>
    <div class="panel text-muted">Belum pernah dipindai.</div>
<?php else: ?>
    <div class="table-responsive bg-white shadow-sm rounded">
        <table class="table align-middle mb-0">
            <thead class="table-light"><tr><th scope="col">Waktu</th><th scope="col">Hasil</th><th scope="col">Gate</th><th scope="col">Petugas</th></tr></thead>
            <tbody>
            <?php foreach ($scan as $r): ?>
                <?php $h = $hasil[$r['result']] ?? [$r['result'], 'warn']; ?>
                <tr>
                    <td class="text-nowrap"><?= esc(tgl_id($r['scanned_at'], true, false)) ?></td>
                    <td><span class="res res-<?= esc($h[1]) ?>"><?= esc($h[0]) ?></span></td>
                    <td><?= esc($r['gate'] ?: '-') ?></td>
                    <td><?= esc($r['petugas'] ?? '-') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?= $this->endSection() ?>
