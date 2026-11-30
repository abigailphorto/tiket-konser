<?= $this->extend('layouts/buyer') ?>

<?= $this->section('title') ?><?= esc($event['name']) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
helper('tampilan');
$reserved = $event['seating_type'] === 'reserved';
[$tgl, $bln] = tgl_lencana($event['starts_at']);
?>

<div class="poster <?= poster_kelas((string) $event['name']) ?> py-5">
    <div class="container position-relative" style="z-index:1">
        <a href="/" class="crumb text-white"><?= ikon('back') ?> Semua event</a>
        <h1 class="text-white fw-bold mb-3" style="font-size: clamp(1.8rem, 4.5vw, 2.8rem); max-width: 22ch;"><?= esc($event['name']) ?></h1>
        <ul class="meta text-white" style="color:#fff">
            <li><?= ikon('calendar') ?><span><?= esc(tgl_id($event['starts_at'])) ?></span></li>
            <li><?= ikon('pin') ?><span><?= esc($event['venue']) ?>, <?= esc($event['city']) ?></span></li>
        </ul>
    </div>
    <span class="poster-note" aria-hidden="true"><?= ikon('music', 160) ?></span>
</div>

<div class="container py-5">
    <div class="row g-4 g-lg-5">
        <div class="col-lg-5 order-lg-1">
            <h2 class="h4 mb-3">Tentang event</h2>
            <?php if ($reserved): ?>
                <div class="alert alert-info d-flex gap-2" role="note">
                    <?= ikon('user', 20) ?>
                    <div>Event ini bertempat duduk. Nomor KTP (NIK) pemegang tiket wajib diisi saat pemesanan.</div>
                </div>
            <?php endif; ?>
            <p style="line-height:1.75"><?= nl2br(esc($event['description'])) ?></p>
        </div>

        <div class="col-lg-7 order-lg-2">
            <h2 class="h4 mb-3" id="pilih-tiket">Pilih tiket</h2>

            <div role="list" aria-labelledby="pilih-tiket">
                <?php foreach ($ticketTypes as $t): ?>
                    <?php $sisa = (int) $t['quota'] - (int) $t['reserved_count']; ?>
                    <div class="ticket-option <?= $sisa <= 0 ? 'is-soldout' : '' ?>" role="listitem">
                        <div>
                            <h3><?= esc($t['name']) ?></h3>
                            <?php if (! empty($t['description'])): ?>
                                <p class="desc"><?= esc($t['description']) ?></p>
                            <?php endif; ?>
                            <?php if ($sisa <= 0): ?>
                                <span class="stock out">Habis terjual</span>
                            <?php elseif ($sisa <= 10): ?>
                                <span class="stock low">Tinggal <?= $sisa ?> tiket</span>
                            <?php else: ?>
                                <span class="stock ok">Tersedia <?= $sisa ?> tiket</span>
                            <?php endif; ?>
                        </div>
                        <div class="buy">
                            <span class="price"><?= rupiah($t['price']) ?></span>
                            <?php if ($reserved): ?>
                                <button class="btn btn-secondary" disabled>Segera hadir</button>
                            <?php elseif ($sisa <= 0): ?>
                                <button class="btn btn-secondary" disabled>Habis</button>
                            <?php else: ?>
                                <a class="btn btn-primary" href="/events/<?= esc($event['slug']) ?>/beli/<?= (int) $t['id'] ?>">
                                    Beli<span class="visually-hidden"> tiket <?= esc($t['name']) ?></span> <?= ikon('arrow', 16) ?>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if (empty($ticketTypes)): ?>
                <div class="panel text-muted">Belum ada kategori tiket untuk event ini.</div>
            <?php endif; ?>

            <p class="text-muted small mt-3 mb-0">Kamu perlu masuk dengan akun Google sebelum membayar. Tiket berupa kode QR yang bisa diunduh dari halaman <a href="/tiket-saya">Tiket Saya</a>.</p>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
