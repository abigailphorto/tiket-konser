<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<?php
$errors  = session('errors') ?? [];
$success = session('success');
$eid     = (int) $event['id'];
?>
<header class="page-top">
    <div>
        <h1 class="page-title">Kategori tiket</h1>
        <p class="page-sub">Atur nama, harga, dan kuota tiap kategori untuk <?= esc($event['name']) ?>.</p>
    </div>
    <div class="page-actions"><?php if ($event['status'] === 'published'): ?><span class="badge text-bg-success">Event sudah terbit</span><?php else: ?><span class="badge text-bg-secondary">Draft</span><?php endif; ?></div>
</header>

<?php if ($success): ?><div class="alert alert-success"><?= esc($success) ?></div><?php endif; ?>
<?php if ($errors): ?>
    <div class="alert alert-danger">
        <ul class="mb-0">
            <?php foreach ($errors as $e): ?><li><?= esc($e) ?></li><?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="table-responsive bg-white shadow-sm rounded mb-4">
    <table class="table align-middle mb-0">
        <thead class="table-light">
            <tr>
                <th>Nama</th>
                <th style="width: 150px;">Harga (Rp)</th>
                <th style="width: 100px;">Kuota</th>
                <th>Dipesan</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($types as $t): ?>
            <?php $fid = 'f' . (int) $t['id']; ?>
            <tr>
                <td>
                    <input form="<?= $fid ?>" name="name" class="form-control form-control-sm mb-1" maxlength="100" required value="<?= esc($t['name']) ?>">
                    <input form="<?= $fid ?>" name="description" class="form-control form-control-sm" maxlength="255" placeholder="Keterangan (opsional)" value="<?= esc($t['description'] ?? '') ?>">
                </td>
                <td><input form="<?= $fid ?>" name="price" inputmode="numeric" class="form-control form-control-sm" required value="<?= (int) $t['price'] ?>"></td>
                <td><input form="<?= $fid ?>" name="quota" type="number" min="1" class="form-control form-control-sm" required value="<?= (int) $t['quota'] ?>"></td>
                <td><?= (int) $t['reserved_count'] ?></td>
                <td class="text-end text-nowrap">
                    <button form="<?= $fid ?>" class="btn btn-sm btn-primary">Simpan</button>
                    <?php if ((int) $t['dipakai'] === 0): ?>
                        <form id="d<?= (int) $t['id'] ?>" method="post" action="/admin/kategori/<?= (int) $t['id'] ?>/hapus" class="d-inline"
                              onsubmit="return confirm('Hapus kategori ini?');">
                            <button class="btn btn-sm btn-outline-danger">Hapus</button>
                        </form>
                    <?php else: ?>
                        <button class="btn btn-sm btn-outline-secondary" disabled title="Sudah ada pesanan/tiket">Hapus</button>
                    <?php endif; ?>
                    <form id="<?= $fid ?>" method="post" action="/admin/kategori/<?= (int) $t['id'] ?>"></form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($types)): ?>
            <tr><td colspan="5" class="text-muted">Belum ada kategori. Tambahkan di bawah.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<h2 class="h5 mb-3">Tambah kategori</h2>
<form method="post" action="/admin/events/<?= $eid ?>/kategori" class="panel mb-4">
    <div class="row g-2">
        <div class="col-md-4">
            <label class="form-label" for="n-name">Nama</label>
            <input id="n-name" name="name" class="form-control" maxlength="100" required placeholder="mis. Regular" value="<?= esc(old('name', null, false) ?? '') ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label" for="n-price">Harga (Rp)</label>
            <input id="n-price" name="price" inputmode="numeric" class="form-control" required placeholder="150000" value="<?= esc(old('price', null, false) ?? '') ?>">
        </div>
        <div class="col-md-2">
            <label class="form-label" for="n-quota">Kuota</label>
            <input id="n-quota" name="quota" type="number" min="1" class="form-control" required value="<?= esc(old('quota', null, false) ?? '') ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label" for="n-desc">Keterangan</label>
            <input id="n-desc" name="description" class="form-control" maxlength="255" value="<?= esc(old('description', null, false) ?? '') ?>">
        </div>
    </div>
    <button class="btn btn-primary mt-3">+ Tambah kategori</button>
</form>

<form method="post" action="/admin/events/<?= $eid ?>/terbit">
    <?php if ($event['status'] === 'draft'): ?>
        <button class="btn btn-primary">Terbitkan event</button>
    <?php elseif ($event['status'] === 'published'): ?>
        <button class="btn btn-outline-secondary">Kembalikan ke draft</button>
    <?php endif; ?>
    <a href="/admin/events/<?= $eid ?>" class="btn btn-outline-secondary">Selesai</a>
</form>
<?= $this->endSection() ?>
