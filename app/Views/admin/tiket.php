<?= $this->extend('layouts/admin') ?>

<?= $this->section('title') ?>Daftar tiket<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
helper(['url', 'tampilan']);
$eid = (int) $event['id'];
$label = ['valid' => ['success', 'Valid'], 'used' => ['dark', 'Sudah masuk'], 'void' => ['danger', 'Dibatalkan']];
$qs = static fn (array $tambah) => '?' . http_build_query(array_filter(
    array_merge(['q' => $q, 'status' => $status, 'unduh' => $unduh, 'urut' => $urut, 'arah' => $urut !== '' ? $arah : ''], $tambah),
    static fn ($v) => $v !== '' && $v !== null && $v !== 1
));
// Header yang bisa diurutkan: klik sekali naik, klik lagi turun
$th = static function (string $kunci, string $teks) use ($urut, $arah, $qs): string {
    $aktif = $urut === $kunci;
    $baru  = $aktif && $arah === 'asc' ? 'desc' : 'asc';
    $sort  = $aktif ? ($arah === 'asc' ? 'ascending' : 'descending') : 'none';

    return '<th scope="col" aria-sort="' . $sort . '"><a class="th-sort" href="' . esc($qs(['urut' => $kunci, 'arah' => $baru, 'hal' => 1]), 'attr') . '">'
        . esc($teks) . '<span class="th-arrow" aria-hidden="true"></span></a></th>';
};
$dari = $total === 0 ? 0 : ($hal - 1) * $perHal + 1;
$sampai = min($total, $hal * $perHal);
?>
<header class="page-top">
    <div>
        <h1 class="page-title">Daftar tiket</h1>
        <p class="page-sub">Cari tiket berdasarkan nama pemegang atau kode pesanan, lihat berapa kali QR-nya diunduh, dan buka riwayat lengkapnya bila perlu.</p>
    </div>
    <div class="page-actions"><a class="btn btn-outline-secondary" href="/admin/events/<?= $eid ?>/ekspor/tiket">Ekspor CSV</a></div>
</header>

<?php if (! $siapUnduh): ?>
    <div class="alert alert-warning" role="alert">
        <strong>Satu langkah lagi untuk menghitung download.</strong> Buka file <code>ticket_downloads.sql</code> di folder project,
        jalankan isinya sekali di phpMyAdmin atau HeidiSQL (pilih database tiket-konser), lalu muat ulang halaman ini.
        Daftar tiket di bawah tetap bisa dipakai.
    </div>
<?php else: ?>
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3"><div class="live-card stat"><span class="live-label">Tiket aktif</span><strong><?= number_format($ringkas['tiket'], 0, ',', '.') ?></strong></div></div>
        <div class="col-6 col-md-3"><div class="live-card stat"><span class="live-label">Pernah diunduh</span><strong><?= number_format($ringkas['diunduh'], 0, ',', '.') ?></strong></div></div>
        <div class="col-6 col-md-3"><div class="live-card stat"><span class="live-label">Belum diunduh</span><strong><?= number_format(max(0, $ringkas['tiket'] - $ringkas['diunduh']), 0, ',', '.') ?></strong></div></div>
        <div class="col-6 col-md-3"><div class="live-card stat"><span class="live-label">Total unduhan</span><strong><?= number_format($ringkas['kali'], 0, ',', '.') ?></strong></div></div>
    </div>
<?php endif; ?>

<form method="get" class="panel mb-3" role="search" aria-label="Cari tiket">
    <?php if ($urut !== ''): ?><input type="hidden" name="urut" value="<?= esc($urut, 'attr') ?>"><input type="hidden" name="arah" value="<?= esc($arah, 'attr') ?>"><?php endif; ?>
    <div class="row g-2 align-items-end">
        <div class="col-12 col-md-5">
            <label class="form-label" for="q">Cari</label>
            <input id="q" name="q" class="form-control" value="<?= esc($q, 'attr') ?>" placeholder="Nama pemegang atau kode pesanan">
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label" for="status">Status</label>
            <select id="status" name="status" class="form-select">
                <option value="">Semua</option>
                <?php foreach ($label as $k => $v): ?>
                    <option value="<?= $k ?>" <?= $status === $k ? 'selected' : '' ?>><?= esc($v[1]) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php if ($siapUnduh): ?>
        <div class="col-6 col-md-2">
            <label class="form-label" for="unduh">Download</label>
            <select id="unduh" name="unduh" class="form-select">
                <option value="">Semua</option>
                <option value="belum" <?= $unduh === 'belum' ? 'selected' : '' ?>>Belum pernah</option>
                <option value="sering" <?= $unduh === 'sering' ? 'selected' : '' ?>>3× atau lebih</option>
            </select>
        </div>
        <?php endif; ?>
        <div class="col-12 col-md-auto d-flex gap-2">
            <button class="btn btn-primary">Terapkan</button>
            <?php if ($q !== '' || $status !== '' || $unduh !== ''): ?><a class="btn btn-outline-secondary" href="/admin/events/<?= $eid ?>/tiket">Reset</a><?php endif; ?>
        </div>
    </div>
</form>

<?php if ($rows === []): ?>
    <div class="panel text-center py-5">
        <div class="text-muted mb-2"><?= ikon('ticket', 36) ?></div>
        <h2 class="h6">Tidak ada tiket yang cocok</h2>
        <p class="text-muted mb-0">Coba ubah kata kunci atau filter.</p>
    </div>
<?php else: ?>
    <p class="text-muted small mb-2" aria-live="polite">Menampilkan <?= $dari ?>–<?= $sampai ?> dari <?= number_format($total, 0, ',', '.') ?> tiket</p>
    <div class="table-responsive bg-white shadow-sm rounded">
        <table class="table align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <?= $th('nama', 'Pemegang tiket') ?>
                    <?= $th('kategori', 'Kategori') ?>
                    <th scope="col">Pesanan</th>
                    <?= $th('status', 'Status') ?>
                    <?php if ($siapUnduh): ?><?= $th('unduh', 'Download') ?><?php endif; ?>
                    <?= $th('masuk', 'Scan') ?>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <?php $s = $label[$r['status']] ?? ['secondary', $r['status']]; ?>
                <tr>
                    <td><a class="fw-semibold text-decoration-none" href="/admin/events/<?= $eid ?>/tiket/<?= (int) $r['id'] ?>"><?= esc($r['holder_name']) ?></a></td>
                    <td><?= esc($r['type_name']) ?></td>
                    <td><code class="text-nowrap"><?= esc($r['order_code']) ?></code></td>
                    <td><span class="badge text-bg-<?= $s[0] ?>"><?= esc($s[1]) ?></span></td>
                    <?php if ($siapUnduh): ?>
                        <td>
                            <?php $n = (int) ($r['unduhan'] ?? 0); ?>
                            <?php if ($n === 0): ?>
                                <span class="text-muted">Belum</span>
                            <?php else: ?>
                                <strong><?= $n ?>×</strong>
                                <?php if ($n >= 3): ?><span class="badge text-bg-warning ms-1">Cek</span><?php endif; ?>
                                <br><small class="text-muted">Terakhir <?= esc(tgl_id($r['unduh_terakhir'], true, false)) ?></small>
                            <?php endif; ?>
                        </td>
                    <?php endif; ?>
                    <td class="text-nowrap">
                        <?php if ($r['status'] === 'used'): ?>
                            <?= esc(tgl_id($r['used_at'], true, false)) ?>
                        <?php else: ?>
                            <span class="text-muted">—</span>
                        <?php endif; ?>
                        <?php if ((int) $r['percobaan_scan'] > 1): ?>
                            <br><small class="text-danger"><?= (int) $r['percobaan_scan'] ?> percobaan scan</small>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($halaman > 1): ?>
        <nav class="d-flex justify-content-between align-items-center mt-3" aria-label="Halaman daftar tiket">
            <a class="btn btn-outline-secondary btn-sm <?= $hal <= 1 ? 'disabled' : '' ?>" <?= $hal <= 1 ? 'aria-disabled="true" tabindex="-1"' : '' ?> href="<?= $qs(['hal' => $hal - 1]) ?>">&larr; Sebelumnya</a>
            <span class="text-muted small">Halaman <?= $hal ?> dari <?= $halaman ?></span>
            <a class="btn btn-outline-secondary btn-sm <?= $hal >= $halaman ? 'disabled' : '' ?>" <?= $hal >= $halaman ? 'aria-disabled="true" tabindex="-1"' : '' ?> href="<?= $qs(['hal' => $hal + 1]) ?>">Berikutnya &rarr;</a>
        </nav>
    <?php endif; ?>
<?php endif; ?>
<?= $this->endSection() ?>
