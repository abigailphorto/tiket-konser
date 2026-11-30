<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<?php $errors = session('errors') ?? []; ?>
<header class="page-top">
    <div>
        <h1 class="page-title">Petugas gate</h1>
        <p class="page-sub">Akun petugas yang memindai tiket di pintu masuk lewat aplikasi HP.</p>
    </div>
    
</header>

<?php if (session('success')): ?><div class="alert alert-success"><?= esc(session('success')) ?></div><?php endif; ?>
<?php if ($errors): ?>
    <div class="alert alert-danger"><ul class="mb-0">
        <?php foreach ($errors as $e): ?><li><?= esc($e) ?></li><?php endforeach; ?>
    </ul></div>
<?php endif; ?>

<div class="table-responsive bg-white shadow-sm rounded mb-4">
    <table class="table align-middle mb-0" data-tabel data-cari="Cari nama atau email"
           data-filter='[{"attr":"status","label":"Semua status","opsi":{"1":"Aktif","0":"Nonaktif"}}]'>
        <thead class="table-light">
            <tr><th data-urut="teks">Nama</th><th data-urut="teks">Email</th><th data-urut="angka">Event</th><th data-urut="angka">Status</th><th></th></tr>
        </thead>
        <tbody>
        <?php foreach ($staff as $s): ?>
            <tr data-status="<?= (int) $s['is_active'] === 1 ? '1' : '0' ?>">
                <td data-v="<?= esc($s['name'], 'attr') ?>"><strong><?= esc($s['name']) ?></strong></td>
                <td><?= esc($s['email']) ?></td>
                <td><?= (int) $s['jml_event'] ?></td>
                <td data-v="<?= (int) $s['is_active'] === 1 ? 1 : 0 ?>">
                    <?php if ((int) $s['is_active'] === 1): ?>
                        <span class="badge text-bg-success">Aktif</span>
                    <?php else: ?>
                        <span class="badge text-bg-secondary">Nonaktif</span>
                    <?php endif; ?>
                </td>
                <td class="text-end"><a class="btn btn-sm btn-primary" href="/admin/petugas/<?= (int) $s['id'] ?>">Kelola</a></td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($staff)): ?>
            <tr><td colspan="5" class="text-muted">Belum ada petugas.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<h2 class="h5 mb-3">Tambah petugas</h2>
<form method="post" action="/admin/petugas" class="panel" style="max-width: 720px;">
    <div class="row g-2">
        <div class="col-md-4">
            <label class="form-label" for="n-name">Nama</label>
            <input id="n-name" name="name" class="form-control" maxlength="120" required value="<?= esc(old('name', null, false) ?? '') ?>">
        </div>
        <div class="col-md-4">
            <label class="form-label" for="n-email">Email</label>
            <input id="n-email" type="email" name="email" class="form-control" required value="<?= esc(old('email', null, false) ?? '') ?>">
        </div>
        <div class="col-md-4">
            <label class="form-label" for="n-pass">Password (min. 8 karakter)</label>
            <input id="n-pass" type="password" name="password" class="form-control" minlength="8" maxlength="72" required autocomplete="new-password">
        </div>
    </div>
    <button class="btn btn-primary mt-3">+ Tambah petugas</button>
</form>
<?= $this->endSection() ?>
