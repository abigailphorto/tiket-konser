<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<?php
helper('tampilan');
$rp = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');

$labelTiket = [
    'valid' => ['success', 'Valid'],
    'used'  => ['dark', 'Sudah masuk'],
    'void'  => ['danger', 'Dibatalkan'],
];
$labelScan = [
    'success'           => ['success', 'Berhasil'],
    'already_used'      => ['danger', 'Sudah dipakai'],
    'not_found'         => ['warning', 'Tidak ditemukan'],
    'wrong_event'       => ['warning', 'Event berbeda'],
    'void'              => ['danger', 'Dibatalkan'],
    'invalid_signature' => ['danger', 'Tanda tangan salah'],
];
?>
<?php if (session('success')): ?><div class="alert alert-success"><?= esc(session('success')) ?></div><?php endif; ?>
<?php if (session('errors')): ?>
    <div class="alert alert-danger"><ul class="mb-0">
        <?php foreach (session('errors') as $err): ?><li><?= esc($err) ?></li><?php endforeach; ?>
    </ul></div>
<?php endif; ?>

<?php $eid = (int) $event['id']; ?>
<header class="page-top">
    <div>
        <h1 class="page-title"><?= esc($event['name']) ?></h1>
        <p class="page-sub"><?= esc($event['venue']) ?>, <?= esc($event['city'] ?? '') ?> &middot; <?= esc(tgl_id($event['starts_at'])) ?></p>
    </div>
    <div class="page-actions">
        <?php if ($event['status'] === 'published'): ?>
            <span class="badge text-bg-success">Terbit</span>
        <?php else: ?>
            <span class="badge text-bg-secondary"><?= esc($event['status']) ?></span>
        <?php endif; ?>
        <a href="/admin/events/<?= $eid ?>/live" class="btn btn-primary">&#9679; Dashboard live</a>
        <div class="dropdown">
            <button class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">Ekspor CSV</button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item" href="/admin/events/<?= $eid ?>/ekspor/tiket">Daftar tiket</a></li>
                <li><a class="dropdown-item" href="/admin/events/<?= $eid ?>/ekspor/scan">Riwayat scan</a></li>
                <li><a class="dropdown-item" href="/admin/events/<?= $eid ?>/ekspor/pesanan">Daftar pesanan</a></li>
            </ul>
        </div>
        <?php if (in_array($event['status'], ['draft', 'published'], true)): ?>
            <form method="post" action="/admin/events/<?= $eid ?>/terbit" class="m-0">
                <?= csrf_field() ?>
                <?php if ($event['status'] === 'draft'): ?>
                    <button class="btn btn-primary">Terbitkan</button>
                <?php else: ?>
                    <button class="btn btn-outline-secondary">Kembalikan ke draft</button>
                <?php endif; ?>
            </form>
        <?php endif; ?>
    </div>
</header>

<ul class="nav nav-pills mb-4">
    <li class="nav-item"><a class="nav-link" href="#kategori">Kategori tiket</a></li>
    <li class="nav-item"><a class="nav-link" href="#tiket">Daftar tiket</a></li>
    <li class="nav-item"><a class="nav-link" href="#riwayat">Riwayat scan</a></li>
</ul>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3"><div class="live-card stat"><span class="live-label">Tiket terjual</span><strong><?= number_format((int) $summary['terjual'], 0, ',', '.') ?></strong></div></div>
    <div class="col-6 col-lg-3"><div class="live-card stat"><span class="live-label">Sudah masuk</span><strong><?= number_format((int) $summary['masuk'], 0, ',', '.') ?> <small>/ <?= number_format((int) $summary['terjual'], 0, ',', '.') ?></small></strong></div></div>
    <div class="col-6 col-lg-3"><div class="live-card stat"><span class="live-label">Pendapatan</span><strong class="money"><?= $rp($summary['pendapatan']) ?></strong></div></div>
    <div class="col-6 col-lg-3"><div class="live-card stat"><span class="live-label">Pesanan menunggu bayar</span><strong><?= number_format((int) $summary['pending'], 0, ',', '.') ?></strong></div></div>
</div>

<h2 class="h5 mb-3" id="kategori">Kategori tiket</h2>
<div class="table-responsive bg-white shadow-sm rounded mb-5">
    <table class="table align-middle mb-0">
        <thead class="table-light">
            <tr>
                <th>Kategori</th>
                <th>Harga</th>
                <th>Kuota</th>
                <th>Terpesan*</th>
                <th>Terjual</th>
                <th>Masuk</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($types as $t): ?>
            <tr>
                <td><strong><?= esc($t['name']) ?></strong></td>
                <td><?= $rp($t['price']) ?></td>
                <td><?= (int) $t['quota'] ?></td>
                <td><?= (int) $t['reserved_count'] ?></td>
                <td><?= (int) $t['terjual'] ?></td>
                <td><?= (int) $t['masuk'] ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($types)): ?>
            <tr><td colspan="6" class="text-muted">Belum ada kategori tiket.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<p class="text-muted small" style="margin-top: -2.5rem;">
    *Terpesan = stok yang ditahan (pesanan menunggu bayar + sudah dibayar). Terjual = tiket yang sudah terbit.
</p>

<h2 class="h5 mb-3 mt-4" id="tiket">Daftar tiket</h2>
<form method="get" action="/admin/events/<?= (int) $event['id'] ?>#tiket" class="row g-2 mb-3">
    <div class="col-md-5">
        <input type="text" name="q" value="<?= esc($q) ?>" class="form-control" placeholder="Cari nama pemegang atau kode pesanan">
    </div>
    <div class="col-md-3">
        <select name="status" class="form-select">
            <option value="">Semua status</option>
            <option value="valid" <?= $status === 'valid' ? 'selected' : '' ?>>Valid</option>
            <option value="used" <?= $status === 'used' ? 'selected' : '' ?>>Sudah masuk</option>
            <option value="void" <?= $status === 'void' ? 'selected' : '' ?>>Dibatalkan</option>
        </select>
    </div>
    <div class="col-md-4 d-flex gap-2">
        <button class="btn btn-primary">Terapkan</button>
        <a class="btn btn-outline-secondary" href="/admin/events/<?= (int) $event['id'] ?>#tiket">Reset</a>
    </div>
</form>

<div class="table-responsive bg-white shadow-sm rounded mb-5">
    <table class="table align-middle mb-0" data-tabel>
        <thead class="table-light">
            <tr>
                <th data-urut="teks">Pemegang tiket</th>
                <th data-urut="teks">Kategori</th>
                <th data-urut="teks">Pesanan</th>
                <th>Kode</th>
                <th data-urut="teks">Status</th>
                <th data-urut="angka">Masuk pada</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($tickets as $t): ?>
            <?php [$warna, $teks] = $labelTiket[$t['status']] ?? ['secondary', $t['status']]; ?>
            <tr>
                <td><?= esc($t['holder_name']) ?></td>
                <td><?= esc($t['type_name']) ?></td>
                <td><small><?= esc($t['order_code']) ?></small></td>
                <td><code><?= esc(substr($t['code'], 0, 8)) ?>&hellip;</code></td>
                <td><span class="badge text-bg-<?= $warna ?>"><?= esc($teks) ?></span></td>
                <td data-v="<?= $t['used_at'] ? (int) strtotime($t['used_at']) : 0 ?>"><?= $t['used_at'] ? tgl_id($t['used_at'], true, false) : '-' ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($tickets)): ?>
            <tr><td colspan="6" class="text-muted">Tidak ada tiket yang cocok.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<?php if (count($tickets) >= 200): ?>
    <p class="text-muted small" style="margin-top: -2.5rem;">Menampilkan 200 tiket terbaru. Gunakan pencarian untuk mempersempit.</p>
<?php endif; ?>

<h2 class="h5 mb-3 mt-4" id="riwayat">Riwayat scan (50 terakhir)</h2>
<div class="table-responsive bg-white shadow-sm rounded">
    <table class="table align-middle mb-0" data-tabel data-cari="Cari nama, gate, atau petugas"
           data-filter='[{"attr":"hasil","label":"Semua hasil","opsi":{"success":"Berhasil","already_used":"Sudah dipakai","not_found":"Tidak ditemukan","wrong_event":"Event berbeda","void":"Dibatalkan","invalid_signature":"Tanda tangan salah"}}]'>
        <thead class="table-light">
            <tr>
                <th data-urut="angka">Waktu</th>
                <th data-urut="teks">Pemegang tiket</th>
                <th data-urut="teks">Gate</th>
                <th data-urut="teks">Petugas</th>
                <th data-urut="teks">Hasil</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($logs as $l): ?>
            <?php [$warna, $teks] = $labelScan[$l['result']] ?? ['secondary', $l['result']]; ?>
            <tr data-hasil="<?= esc($l['result'], 'attr') ?>">
                <td data-v="<?= (int) strtotime($l['scanned_at']) ?>"><?= tgl_id($l['scanned_at'], true, false) ?></td>
                <td><?= esc($l['holder_name'] ?? '-') ?></td>
                <td><?= esc($l['gate'] ?? '-') ?></td>
                <td><?= esc($l['petugas'] ?? '-') ?></td>
                <td><span class="badge text-bg-<?= $warna ?>"><?= esc($teks) ?></span></td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($logs)): ?>
            <tr><td colspan="5" class="text-muted">Belum ada scan.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<?= $this->endSection() ?>
