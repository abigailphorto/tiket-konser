<?= $this->extend('layouts/buyer') ?>

<?= $this->section('title') ?>Event Tersedia<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php helper('tampilan'); ?>

<section class="hero" aria-labelledby="judul-hero">
    <div class="container position-relative">
        <h1 id="judul-hero">Temukan konser favoritmu</h1>
        <p class="mt-3 mb-0">Pilih event, pesan tiket dalam hitungan menit, dan tunjukkan QR di pintu masuk. Tanpa antre, tanpa ribet.</p>
        <ul class="hero-points">
            <li><?= ikon('check') ?> Tiket resmi dari penyelenggara</li>
            <li><?= ikon('check') ?> Masuk cukup dengan kode QR</li>
            <li><?= ikon('check') ?> Login pakai akun Google</li>
        </ul>
    </div>
</section>

<div class="container pt-5">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
        <div>
            <h2 class="h3 mb-1">Event tersedia</h2>
            <p class="text-muted mb-0"><?= count($events) ?> event bisa kamu pesan sekarang</p>
        </div>
    </div>

    <?php if (empty($events)): ?>
        <div class="panel text-center py-5">
            <div class="text-muted mb-2"><?= ikon('music', 40) ?></div>
            <h3 class="h5">Belum ada event</h3>
            <p class="text-muted mb-0">Event baru akan muncul di sini. Silakan cek lagi nanti.</p>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <?php foreach ($events as $e): ?>
            <?php [$tgl, $bln] = tgl_lencana($e['starts_at']); ?>
            <div class="col-md-6 col-lg-4">
                <article class="event-card">
                    <div class="poster <?= poster_kelas((string) $e['name']) ?>">
                        <div class="date-badge" aria-hidden="true"><strong><?= $tgl ?></strong><span><?= $bln ?></span></div>
                        <span class="poster-note"><?= ikon('music', 84) ?></span>
                    </div>
                    <div class="card-body">
                        <h3 class="h5 mb-3"><?= esc($e['name']) ?></h3>
                        <ul class="meta">
                            <li><?= ikon('calendar') ?><span><?= esc(tgl_id($e['starts_at'])) ?></span></li>
                            <li><?= ikon('pin') ?><span><?= esc($e['venue']) ?>, <?= esc($e['city']) ?></span></li>
                        </ul>
                        <?php if ($e['seating_type'] === 'reserved'): ?>
                            <span class="badge text-bg-info mt-2">Bertempat duduk</span>
                        <?php endif; ?>
                    </div>
                    <div class="card-foot d-flex justify-content-between align-items-center gap-3">
                        <div>
                            <span class="price-from">Mulai dari</span>
                            <span class="price"><?= rupiah($e['price_from']) ?></span>
                        </div>
                        <a href="/events/<?= esc($e['slug']) ?>" class="btn btn-primary stretched-link">
                            Lihat Detail<span class="visually-hidden">: <?= esc($e['name']) ?></span>
                        </a>
                    </div>
                </article>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?= $this->endSection() ?>
