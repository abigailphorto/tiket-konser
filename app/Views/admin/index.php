<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<?php
helper('tampilan');
$totalTerjual    = array_sum(array_column($events, 'terjual'));
$totalMasuk      = array_sum(array_column($events, 'masuk'));
$totalPendapatan = array_sum(array_column($events, 'pendapatan'));
?>
<header class="page-top">
    <div>
        <h1 class="page-title">Dashboard</h1>
        <p class="page-sub">Ringkasan semua event, penjualan tiket, dan check-in.</p>
    </div>
    <div class="page-actions"><a href="/admin/events/baru" class="btn btn-primary">+ Buat event</a></div>
</header>
<?php if (session('success')): ?><div class="alert alert-success"><?= esc(session('success')) ?></div><?php endif; ?>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3"><div class="live-card stat"><span class="live-label">Event</span><strong><?= count($events) ?></strong></div></div>
    <div class="col-6 col-lg-3"><div class="live-card stat"><span class="live-label">Tiket terjual</span><strong><?= number_format((int) $totalTerjual, 0, ',', '.') ?></strong></div></div>
    <div class="col-6 col-lg-3"><div class="live-card stat"><span class="live-label">Sudah masuk</span><strong><?= number_format((int) $totalMasuk, 0, ',', '.') ?></strong></div></div>
    <div class="col-6 col-lg-3"><div class="live-card stat stat-oranye"><span class="live-label">Pendapatan</span><strong class="money">Rp <?= number_format((float) $totalPendapatan, 0, ',', '.') ?></strong></div></div>
</div>

<h2 class="h5 mb-3">Semua event</h2>

<div class="table-responsive bg-white shadow-sm rounded">
    <table class="table align-middle mb-0" data-tabel data-cari="Cari nama event"
           data-filter='[{"attr":"status","label":"Semua status","opsi":{"published":"Terbit","draft":"Draft"}}]'>
        <thead class="table-light">
            <tr>
                <th data-urut="teks">Event</th>
                <th data-urut="angka">Tanggal</th>
                <th data-urut="angka" style="min-width: 180px;">Terjual / kuota</th>
                <th data-urut="angka">Masuk</th>
                <th data-urut="angka">Pendapatan</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($events as $e): ?>
            <?php
            $kuota   = (int) $e['kuota'];
            $terjual = (int) $e['terjual'];
            $persen  = $kuota > 0 ? min(100, (int) round($terjual / $kuota * 100)) : 0;
            ?>
            <tr data-status="<?= $e['status'] === 'published' ? 'published' : 'draft' ?>">
                <td data-v="<?= esc($e['name'], 'attr') ?>">
                    <strong><?= esc($e['name']) ?></strong><br>
                    <?php if ($e['status'] === 'published'): ?>
                        <span class="badge text-bg-success">Terbit</span>
                    <?php else: ?>
                        <span class="badge text-bg-secondary"><?= esc($e['status']) ?></span>
                    <?php endif; ?>
                    <?php if ($e['seating_type'] === 'reserved'): ?>
                        <span class="badge text-bg-info">Bertempat duduk</span>
                    <?php endif; ?>
                </td>
                <td data-v="<?= (int) strtotime($e['starts_at']) ?>" class="text-nowrap"><?= esc(tgl_id($e['starts_at'], true, false)) ?></td>
                <td data-v="<?= $terjual ?>">
                    <div class="small mb-1"><?= $terjual ?> / <?= $kuota ?> (<?= $persen ?>%)</div>
                    <div class="progress" style="height: 6px;">
                        <div class="progress-bar" style="width: <?= $persen ?>%"></div>
                    </div>
                </td>
                <td data-v="<?= (int) $e['masuk'] ?>" class="text-nowrap"><?= (int) $e['masuk'] ?> / <?= $terjual ?></td>
                <td data-v="<?= (float) $e['pendapatan'] ?>" class="text-nowrap">Rp <?= number_format((float) $e['pendapatan'], 0, ',', '.') ?></td>
                <td class="text-end">
                    <a href="/admin/events/<?= (int) $e['id'] ?>" class="btn btn-sm btn-primary">Detail</a>
                </td>
            </tr>
        <?php endforeach; ?>

        <?php if (empty($events)): ?>
            <tr><td colspan="6" class="text-muted">Belum ada event.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<?= $this->endSection() ?>
