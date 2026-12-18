<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<?php
$edit   = $event !== null;
$action = $edit ? '/admin/events/' . (int) $event['id'] : '/admin/events';
// Nilai field: input lama (setelah gagal validasi) > data event > default
$v = function (string $k, $default = '') use ($event) {
    $old = old($k, null, false);
    if ($old !== null) {
        return $old;
    }
    return $event[$k] ?? $default;
};
$dt = function (string $k) use ($v) {
    $x = $v($k, '');
    return $x === '' ? '' : date('Y-m-d\TH:i', strtotime($x));
};
$errors = session('errors') ?? [];
?>
<header class="page-top">
    <div>
        <h1 class="page-title"><?= $edit ? 'Edit event' : 'Buat event baru' ?></h1>
        <p class="page-sub"><?= $edit ? 'Ubah informasi event. Perubahan langsung terlihat oleh pembeli.' : 'Isi informasi dasar event. Kategori tiket diatur setelah event dibuat.' ?></p>
    </div>
    
</header>

<?php if ($errors): ?>
    <div class="alert alert-danger">
        <ul class="mb-0">
            <?php foreach ($errors as $e): ?><li><?= esc($e) ?></li><?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="post" action="<?= $action ?>" class="panel" style="max-width: 720px;" enctype="multipart/form-data">
    <div class="mb-3">
        <label class="form-label" for="name">Nama event</label>
        <input id="name" name="name" class="form-control" maxlength="200" required value="<?= esc($v('name')) ?>">
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-8">
            <label class="form-label" for="venue">Lokasi / venue</label>
            <input id="venue" name="venue" class="form-control" maxlength="200" required value="<?= esc($v('venue')) ?>">
        </div>
        <div class="col-md-4">
            <label class="form-label" for="city">Kota</label>
            <input id="city" name="city" class="form-control" maxlength="100" value="<?= esc($v('city')) ?>">
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-6">
            <label class="form-label" for="starts_at">Mulai</label>
            <input id="starts_at" type="datetime-local" name="starts_at" class="form-control" required value="<?= esc($dt('starts_at')) ?>">
        </div>
        <div class="col-md-6">
            <label class="form-label" for="ends_at">Selesai (opsional)</label>
            <input id="ends_at" type="datetime-local" name="ends_at" class="form-control" value="<?= esc($dt('ends_at')) ?>">
        </div>
    </div>

    <div class="mb-3">
        <label class="form-label" for="description">Deskripsi</label>
        <textarea id="description" name="description" rows="5" class="form-control"><?= esc($v('description')) ?></textarea>
    </div>

    <div class="mb-3">
        <label class="form-label" for="poster">Poster event (opsional)</label>
        <?php if (! empty($posterAda)): ?>
            <?php helper('tampilan'); $posterNow = $edit ? poster_url($event) : null; ?>
            <?php if ($posterNow !== null): ?>
                <div class="mb-2">
                    <img src="<?= esc($posterNow, 'attr') ?>" alt="Poster saat ini" style="max-height: 160px; max-width: 100%; border-radius: 12px; border: 1px solid var(--line);">
                </div>
                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" name="hapus_poster" value="1" id="hapus_poster">
                    <label class="form-check-label" for="hapus_poster">Hapus poster ini (kembali ke poster otomatis)</label>
                </div>
            <?php endif; ?>
            <input id="poster" type="file" name="poster" accept="image/jpeg,image/png,image/webp" class="form-control" aria-describedby="poster-help">
            <div id="poster-help" class="form-text">JPG, PNG, atau WebP, maksimal 2 MB. Paling bagus berbentuk potret (rasio 4:5). Kalau dikosongkan, situs memakai poster otomatis.</div>
        <?php else: ?>
            <div class="alert alert-info mb-0" role="note">
                Fitur poster belum aktif. Jalankan file <code>poster_event.sql</code> sekali di database <code>tiket_konser</code>, lalu muat ulang halaman ini.
            </div>
        <?php endif; ?>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <label class="form-label" for="max">Maks. tiket per akun</label>
            <input id="max" type="number" name="max_tickets_per_user" min="1" max="20" class="form-control" required value="<?= esc($v('max_tickets_per_user', 4)) ?>">
        </div>
        <div class="col-md-6">
            <label class="form-label">Jenis tempat</label>
            <input class="form-control" disabled value="<?= $edit && $event['seating_type'] === 'reserved' ? 'Bertempat duduk' : 'Festival / tanpa tempat duduk' ?>">
            <div class="form-text">Konser bertempat duduk menyusul di tahap berikutnya.</div>
        </div>
    </div>

    <button class="btn btn-primary"><?= $edit ? 'Simpan perubahan' : 'Buat event' ?></button>
    <a href="<?= $edit ? '/admin/events/' . (int) $event['id'] : '/admin' ?>" class="btn btn-outline-secondary">Batal</a>
</form>
<?= $this->endSection() ?>
