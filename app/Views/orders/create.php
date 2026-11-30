<?= $this->extend('layouts/buyer') ?>

<?= $this->section('title') ?>Pesan Tiket<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php helper('tampilan'); ?>

<div class="page-head">
    <div class="container" style="max-width: 760px;">
        <a href="/events/<?= esc($event['slug']) ?>" class="crumb"><?= ikon('back') ?> Kembali ke event</a>
        <h1><?= esc($event['name']) ?></h1>
        <p class="text-muted mb-0"><?= esc(tgl_id($event['starts_at'])) ?> &middot; <?= esc($event['venue']) ?>, <?= esc($event['city']) ?></p>
    </div>
</div>

<div class="container pb-4" style="max-width: 760px;">
    <ol class="steps" aria-label="Langkah pemesanan">
        <li class="done"><span>Pilih tiket</span></li>
        <li class="current" aria-current="step"><span>Data pemegang tiket</span></li>
        <li><span>Pembayaran</span></li>
    </ol>

    <?php if (session('error')): ?>
        <div class="alert alert-danger" role="alert"><?= esc(session('error')) ?></div>
    <?php endif; ?>

    <?php if ($maks < 1): ?>
        <div class="alert alert-warning" role="alert">Tiket kategori ini tidak tersedia.</div>
        <a href="/events/<?= esc($event['slug']) ?>" class="btn btn-outline-primary"><?= ikon('back', 16) ?> Pilih kategori lain</a>
    <?php else: ?>
        <form method="post" action="/orders" class="panel">
            <?= csrf_field() ?>
            <input type="hidden" name="event_id" value="<?= (int) $event['id'] ?>">
            <input type="hidden" name="ticket_type_id" value="<?= (int) $type['id'] ?>">

            <div class="d-flex justify-content-between align-items-start gap-3 pb-3 mb-3 border-bottom">
                <div>
                    <div class="text-muted small">Kategori tiket</div>
                    <div class="fw-bold fs-5"><?= esc($type['name']) ?></div>
                </div>
                <div class="text-end">
                    <div class="text-muted small">Harga per tiket</div>
                    <div class="fw-bold fs-5"><?= rupiah($type['price']) ?></div>
                </div>
            </div>

            <div class="mb-4">
                <label class="form-label" for="qty">Jumlah tiket</label>
                <select id="qty" class="form-select" style="max-width: 160px;" aria-describedby="qty-help">
                    <?php for ($i = 1; $i <= $maks; $i++): ?>
                        <option value="<?= $i ?>"><?= $i ?></option>
                    <?php endfor; ?>
                </select>
                <div id="qty-help" class="form-text">Maksimal <?= (int) $maks ?> tiket untuk kategori ini.</div>
            </div>

            <h2 class="h6">Pemegang tiket</h2>
            <p class="text-muted small">Satu tiket berlaku untuk satu orang. Isi nama lengkap tiap pemegang tiket sesuai identitas.</p>
            <div id="holders"></div>

            <div class="order-summary border-top pt-3 mt-4">
                <div class="d-flex justify-content-between align-items-center">
                    <span class="fw-semibold">Total pembayaran</span>
                    <span class="fs-4 fw-bold" id="total" aria-live="polite"><?= rupiah($type['price']) ?></span>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-lg w-100 mt-4">Lanjut ke Pembayaran <?= ikon('arrow', 18) ?></button>
        </form>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    const qty = document.getElementById('qty');
    const box = document.getElementById('holders');
    const totalEl = document.getElementById('total');
    const harga = <?= json_encode((float) $type['price']) ?>;

    function rupiah(n) {
        return 'Rp ' + Math.round(n).toLocaleString('id-ID');
    }

    function render() {
        if (!qty) return;
        const n = parseInt(qty.value, 10);
        const old = Array.from(box.querySelectorAll('input')).map(i => i.value);
        box.innerHTML = '';
        for (let i = 0; i < n; i++) {
            box.insertAdjacentHTML('beforeend',
                '<div class="mb-3"><label class="form-label" for="holder-' + (i + 1) + '">Nama pemegang tiket ' + (i + 1) + '</label>' +
                '<input id="holder-' + (i + 1) + '" type="text" name="holder_names[]" class="form-control" maxlength="120" required autocomplete="off"></div>');
            box.querySelectorAll('input')[i].value = old[i] || '';
        }
        if (totalEl) totalEl.textContent = rupiah(harga * n);
    }

    if (qty) {
        qty.addEventListener('change', render);
        render();
    }
</script>
<?= $this->endSection() ?>
