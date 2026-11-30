<?= $this->extend('layouts/buyer') ?>

<?= $this->section('title') ?>Pesanan <?= esc($order['order_code']) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
helper('tampilan');
$kedaluwarsa = $expired || $order['status'] === 'expired';
$lunas       = $order['status'] === 'paid';
$menunggu    = $order['status'] === 'pending' && ! $expired;
?>

<div class="page-head">
    <div class="container" style="max-width: 760px;">
        <a href="/tiket-saya" class="crumb"><?= ikon('back') ?> Tiket Saya</a>
        <h1>Pesanan <?= esc($order['order_code']) ?></h1>
    </div>
</div>

<div class="container pb-4" style="max-width: 760px;">
    <ol class="steps" aria-label="Langkah pemesanan">
        <li class="done"><span>Pilih tiket</span></li>
        <li class="done"><span>Data pemegang tiket</span></li>
        <li class="<?= $lunas ? 'done' : ($menunggu ? 'current' : '') ?>" <?= $menunggu ? 'aria-current="step"' : '' ?>><span><?= $lunas ? 'Lunas' : 'Pembayaran' ?></span></li>
    </ol>

    <?php if (session('success')): ?>
        <div class="alert alert-success" role="status"><?= esc(session('success')) ?></div>
    <?php endif; ?>
    <?php if (session('error')): ?>
        <div class="alert alert-danger" role="alert"><?= esc(session('error')) ?></div>
    <?php endif; ?>

    <div class="panel order-summary">
        <div class="d-flex justify-content-between align-items-start gap-3">
            <div>
                <h2 class="h5 mb-1"><?= esc($order['event_name']) ?></h2>
                <p class="text-muted mb-0">
                    <?= esc($order['venue']) ?>, <?= esc($order['city']) ?><br>
                    <?= esc(tgl_id($order['starts_at'])) ?>
                </p>
            </div>
            <?php if ($kedaluwarsa): ?>
                <span class="badge text-bg-secondary">Kedaluwarsa</span>
            <?php elseif ($lunas): ?>
                <span class="badge text-bg-success">Lunas</span>
            <?php else: ?>
                <span class="badge text-bg-warning">Menunggu pembayaran</span>
            <?php endif; ?>
        </div>
        <hr>
        <div class="row-line"><span class="text-muted">Kode pesanan</span><strong><?= esc($order['order_code']) ?></strong></div>
        <?php foreach ($items as $it): ?>
            <div class="row-line">
                <span><?= esc($it['type_name']) ?> &times; <?= (int) $it['quantity'] ?></span>
                <span><?= rupiah($it['subtotal']) ?></span>
            </div>
        <?php endforeach; ?>
        <div class="row-line total"><span>Total</span><span><?= rupiah($order['total_amount']) ?></span></div>
    </div>

    <?php if ($menunggu): ?>
        <div class="panel">
            <h2 class="h6">Pemegang tiket</h2>
            <ol class="mb-3">
                <?php foreach ($holders as $h): ?>
                    <li><?= esc($h['holder_name']) ?></li>
                <?php endforeach; ?>
            </ol>
            <div class="alert alert-warning d-flex gap-2 align-items-start" role="note">
                <?= ikon('clock', 20) ?>
                <div>Bayar sebelum <strong><?= date('H:i', strtotime($order['expires_at'])) ?> WIB</strong>. Kalau lewat, stok dikembalikan.</div>
            </div>
            <form method="post" action="/orders/<?= esc($order['order_code']) ?>/bayar">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-success btn-lg w-100">Bayar (simulasi)</button>
            </form>
            <p class="text-muted small mt-2 mb-0">Mode demo: tombol ini menggantikan pembayaran Midtrans.</p>
        </div>
    <?php endif; ?>

    <?php if ($expired && $order['status'] === 'pending'): ?>
        <div class="alert alert-secondary mt-4" role="status">
            Batas waktu pembayaran sudah lewat. Klik tombol di bawah untuk mengembalikan stok.
        </div>
        <form method="post" action="/orders/<?= esc($order['order_code']) ?>/bayar" class="mb-4">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-outline-secondary">Selesaikan pesanan kedaluwarsa</button>
        </form>
    <?php endif; ?>

    <?php if ($lunas): ?>
        <div class="panel">
            <h2 class="h6">Tiket kamu</h2>
            <?php foreach ($tickets as $t): ?>
                <div class="d-flex justify-content-between align-items-center gap-3 border-bottom py-3">
                    <div>
                        <strong><?= esc($t['holder_name']) ?></strong><br>
                        <small class="text-muted">Kode: <?= esc(substr($t['code'], 0, 8)) ?>&hellip;</small>
                    </div>
                    <span class="badge text-bg-<?= $t['status'] === 'valid' ? 'success' : 'secondary' ?>">
                        <?= esc($t['status']) ?>
                    </span>
                </div>
            <?php endforeach; ?>
            <a href="/tiket-saya" class="btn btn-primary btn-lg w-100 mt-3">Lihat QR Tiket</a>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
