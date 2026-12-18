<?= $this->extend('layouts/buyer') ?>

<?= $this->section('title') ?>Event Tersedia<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
helper('tampilan');

// Alamat chip filter: pertahankan kata kunci dan tanggal, ganti kota
$urlKota = static function (string $k) use ($q, $tgl): string {
    $p = array_filter(['q' => $q, 'tgl' => $tgl, 'kota' => $k], static fn ($v) => $v !== '');

    return '/' . ($p ? '?' . http_build_query($p) : '');
};
$memfilter = $q !== '' || $kota !== '' || $tgl !== '';
?>

<section class="pb-hero" aria-labelledby="judul-hero">
    <svg class="pb-ring" viewBox="0 0 300 300" fill="none" aria-hidden="true" focusable="false">
        <circle cx="150" cy="150" r="140" stroke="#f58a4b" stroke-opacity=".2" stroke-width="2"/>
        <circle cx="150" cy="150" r="90" stroke="#f58a4b" stroke-opacity=".3" stroke-width="2"/>
    </svg>

    <div class="pb-hero-in">
        <div>
            <span class="pb-kicker">Tiket resmi dari penyelenggara</span>
            <h1 id="judul-hero">Cari konser<br>favoritmu</h1>
            <p class="pb-lead">Pilih event, pesan tiket dalam hitungan menit, lalu tunjukkan kode QR di pintu masuk. Tanpa antre, tanpa ribet.</p>

            <form class="pb-search" method="get" action="/" role="search">
                <?php if ($kota !== ''): ?><input type="hidden" name="kota" value="<?= esc($kota, 'attr') ?>"><?php endif; ?>
                <?= ikon('search', 20) ?>
                <input type="search" name="q" value="<?= esc($q, 'attr') ?>" placeholder="Cari event atau lokasi" aria-label="Cari event atau lokasi" autocomplete="off">
                <input type="date" name="tgl" value="<?= esc($tgl, 'attr') ?>" aria-label="Tampilkan event mulai tanggal">
                <button class="pb-btn" type="submit">Cari</button>
            </form>
        </div>

        <?php if ($unggulan !== null): ?>
            <a class="pb-unggulan" href="/events/<?= esc($unggulan['slug']) ?>" aria-label="Event unggulan: <?= esc($unggulan['name'], 'attr') ?>">
                <?= view('partials/poster', ['e' => $unggulan, 'lencana' => true], ['saveData' => false]) ?>
                <div class="isi">
                    <p class="label">EVENT UNGGULAN</p>
                    <h2><?= esc($unggulan['name']) ?></h2>
                    <p class="tempat"><?= esc($unggulan['venue']) ?><?= ! empty($unggulan['city']) ? ', ' . esc($unggulan['city']) : '' ?></p>
                    <div class="baris">
                        <div><small>Mulai dari</small><strong><?= rupiah($unggulan['price_from']) ?></strong></div>
                        <span class="pb-btn gelap kecil">Lihat</span>
                    </div>
                </div>
            </a>
        <?php endif; ?>
    </div>
</section>

<div class="pb-main">
    <?php if (count($daftarKota) > 0): ?>
        <div class="pb-chips" role="group" aria-label="Filter kota">
            <a class="pb-chip <?= $kota === '' ? 'on' : '' ?>" href="<?= esc($urlKota('')) ?>" <?= $kota === '' ? 'aria-current="true"' : '' ?>>Semua</a>
            <?php foreach ($daftarKota as $k): ?>
                <?php $aktif = mb_strtolower($kota) === mb_strtolower($k); ?>
                <a class="pb-chip <?= $aktif ? 'on' : '' ?>" href="<?= esc($urlKota($k)) ?>" <?= $aktif ? 'aria-current="true"' : '' ?>><?= esc($k) ?></a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="pb-sechead">
        <div>
            <h2><?= $memfilter ? 'Hasil pencarian' : 'Event tersedia' ?></h2>
            <p>
                <?php if ($memfilter): ?>
                    <?= count($events) ?> dari <?= (int) $jumlahAll ?> event cocok.
                    <a href="/" class="fw-semibold" style="color:var(--brand-dark)">Hapus filter</a>
                <?php else: ?>
                    <?= (int) $jumlahAll ?> event bisa kamu pesan sekarang
                <?php endif; ?>
            </p>
        </div>
    </div>

    <?php if (empty($events)): ?>
        <div class="pb-kosong">
            <?= ikon('music', 40) ?>
            <h3><?= $memfilter ? 'Tidak ada event yang cocok' : 'Belum ada event' ?></h3>
            <p class="mb-0"><?= $memfilter ? 'Coba kata kunci lain atau hapus filter.' : 'Event baru akan muncul di sini. Silakan cek lagi nanti.' ?></p>
        </div>
    <?php else: ?>
        <div class="pb-grid">
            <?php foreach ($events as $e): ?>
                <article class="pb-card">
                    <?= view('partials/poster', ['e' => $e, 'lencana' => true], ['saveData' => false]) ?>
                    <div class="pb-info">
                        <div class="pb-kapan"><?= esc(tgl_singkat($e['starts_at'])) ?></div>
                        <h3><?= esc($e['name']) ?></h3>
                        <div class="pb-di"><?= ikon('pin', 14) ?><span><?= esc($e['venue']) ?><?= ! empty($e['city']) ? ', ' . esc($e['city']) : '' ?></span></div>
                        <div class="pb-di d-none d-md-flex"><?= ikon('calendar', 14) ?><span><?= esc(tgl_id($e['starts_at'])) ?></span></div>
                    </div>
                    <div class="pb-harga-hp"><?= rupiah($e['price_from']) ?></div>
                    <div class="pb-foot">
                        <div><small>Mulai dari</small><strong><?= rupiah($e['price_from']) ?></strong></div>
                        <span class="pb-btn kecil">Lihat detail</span>
                    </div>
                    <a class="tautan" href="/events/<?= esc($e['slug']) ?>" aria-label="Lihat detail: <?= esc($e['name'], 'attr') ?>"></a>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
