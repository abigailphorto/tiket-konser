<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<?php
helper('tampilan');
$errors = session('errors') ?? [];
$pid    = (int) $staff['id'];
?>
<header class="page-top">
    <div>
        <h1 class="page-title"><?= esc($staff['name']) ?></h1>
        <p class="page-sub"><?= esc($staff['email']) ?></p>
    </div>
    <div class="page-actions"><?php if ((int) $staff['is_active'] === 1): ?><span class="badge text-bg-success">Aktif</span><?php else: ?><span class="badge text-bg-secondary">Nonaktif</span><?php endif; ?></div>
</header>

<?php if (session('success')): ?><div class="alert alert-success"><?= esc(session('success')) ?></div><?php endif; ?>
<?php if ($errors): ?>
    <div class="alert alert-danger"><ul class="mb-0">
        <?php foreach ($errors as $e): ?><li><?= esc($e) ?></li><?php endforeach; ?>
    </ul></div>
<?php endif; ?>

<h2 class="h5 mb-3">Akun</h2>
<form method="post" action="/admin/petugas/<?= $pid ?>" class="panel mb-4" style="max-width: 720px;">
    <div class="row g-2">
        <div class="col-md-6">
            <label class="form-label">Email (tidak bisa diubah)</label>
            <input class="form-control" disabled value="<?= esc($staff['email']) ?>">
        </div>
        <div class="col-md-6">
            <label class="form-label" for="name">Nama</label>
            <input id="name" name="name" class="form-control" maxlength="120" required value="<?= esc($staff['name']) ?>">
        </div>
        <div class="col-md-6">
            <label class="form-label" for="pass">Password baru (kosongkan jika tidak diganti)</label>
            <input id="pass" type="password" name="password" class="form-control" maxlength="72" autocomplete="new-password">
        </div>
        <div class="col-md-6 d-flex align-items-end">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" id="aktif" name="is_active" value="1" <?= (int) $staff['is_active'] === 1 ? 'checked' : '' ?>>
                <label class="form-check-label" for="aktif">Akun aktif</label>
            </div>
        </div>
    </div>
    <p class="text-muted small mt-2 mb-0">Mengganti password atau menonaktifkan akun akan mengeluarkan petugas dari aplikasi di semua HP.</p>
    <button class="btn btn-primary mt-3">Simpan</button>
</form>

<h2 class="h5 mb-3">Penugasan event</h2>
<div class="table-responsive bg-white shadow-sm rounded mb-3">
    <table class="table align-middle mb-0">
        <thead class="table-light">
            <tr><th>Event</th><th>Tanggal</th><th style="min-width: 200px;">Gate</th><th></th></tr>
        </thead>
        <tbody>
        <?php foreach ($assigned as $a): ?>
            <tr>
                <td>
                    <strong><?= esc($a['name']) ?></strong>
                    <?php if ($a['status'] !== 'published'): ?>
                        <span class="badge text-bg-secondary"><?= esc($a['status']) ?></span>
                    <?php endif; ?>
                </td>
                <td><?= tgl_id($a['starts_at'], true, false) ?></td>
                <td>
                    <form method="post" action="/admin/petugas/<?= $pid ?>/tugas" class="d-flex gap-2">
                        <input type="hidden" name="event_id" value="<?= (int) $a['id'] ?>">
                        <input name="gate" class="form-control form-control-sm" maxlength="50" placeholder="mis. Gate 1" value="<?= esc($a['gate'] ?? '') ?>">
                        <button class="btn btn-sm btn-primary">Simpan</button>
                    </form>
                </td>
                <td class="text-end">
                    <form method="post" action="/admin/petugas/<?= $pid ?>/tugas/<?= (int) $a['id'] ?>/hapus"
                          onsubmit="return confirm('Cabut penugasan ini?');">
                        <button class="btn btn-sm btn-outline-danger">Cabut</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($assigned)): ?>
            <tr><td colspan="4" class="text-muted">Belum ditugaskan ke event mana pun.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<p class="text-muted small">Petugas hanya melihat event yang <strong>sudah terbit</strong>.</p>

<?php if ($available): ?>
<form method="post" action="/admin/petugas/<?= $pid ?>/tugas" class="panel" style="max-width: 720px;">
    <div class="row g-2">
        <div class="col-md-6">
            <label class="form-label" for="ev">Tugaskan ke event</label>
            <select id="ev" name="event_id" class="form-select" required>
                <?php foreach ($available as $e): ?>
                    <option value="<?= (int) $e['id'] ?>"><?= esc($e['name']) ?> (<?= tgl_id($e['starts_at'], false, false) ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label" for="gate">Gate</label>
            <input id="gate" name="gate" class="form-control" maxlength="50" placeholder="mis. Gate 1">
        </div>
        <div class="col-md-2 d-flex align-items-end">
            <button class="btn btn-primary w-100">Tugaskan</button>
        </div>
    </div>
</form>
<?php endif; ?>
<?= $this->endSection() ?>
