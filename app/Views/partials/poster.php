<?php
/**
 * Poster event: gambar unggahan EO bila ada, kalau tidak, poster bawaan.
 * Data: $e (baris event), $lencana (tampilkan lencana tanggal, default tidak), $kelas (kelas tambahan).
 */
helper('tampilan');
$url    = poster_url($e);
$varian = poster_varian((string) $e['name']);
[$t, $b] = tgl_lencana($e['starts_at']);
?>
<div class="pk v<?= $varian ?> <?= esc($kelas ?? '', 'attr') ?>">
    <?php if ($url !== null): ?>
        <img src="<?= esc($url, 'attr') ?>" alt="" loading="lazy" decoding="async">
    <?php else: ?>
        <svg viewBox="0 0 100 100" preserveAspectRatio="xMidYMid slice" aria-hidden="true" focusable="false">
            <circle class="art" cx="72" cy="30" r="46"/>
            <circle class="art" cx="72" cy="30" r="28"/>
            <circle class="art isi" cx="72" cy="30" r="11"/>
        </svg>
    <?php endif; ?>
    <?php if (! empty($lencana)): ?>
        <div class="pb-tgl" aria-hidden="true"><strong><?= esc($t) ?></strong><span><?= esc($b) ?></span></div>
    <?php endif; ?>
</div>
