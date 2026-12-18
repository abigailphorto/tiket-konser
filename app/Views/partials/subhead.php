<?php
/**
 * Kepala halaman hitam untuk checkout, pembayaran, dan tiket.
 * Data: $balik (url), $balikLabel, $judul, $sub (opsional),
 *       $langkah (opsional): tiga status 'done' | 'now' | 'todo' untuk Pilih, Data, Bayar.
 */
helper('tampilan');
$label = ['Pilih', 'Data', 'Bayar'];
?>
<div class="pb-sub">
    <svg class="pb-ring" viewBox="0 0 300 300" fill="none" aria-hidden="true"><circle cx="150" cy="150" r="140" stroke="#f58a4b" stroke-opacity=".16" stroke-width="2"/><circle cx="150" cy="150" r="90" stroke="#f58a4b" stroke-opacity=".26" stroke-width="2"/></svg>
    <div class="pb-sub-in">
        <div class="pb-sub-top">
            <a class="pb-sub-back" href="<?= esc($balik, 'attr') ?>" aria-label="<?= esc($balikLabel, 'attr') ?>"><?= ikon('back', 22) ?></a>
            <div class="min-w-0">
                <h1 class="pb-judul"><?= esc($judul) ?></h1>
                <?php if (! empty($sub)): ?><p class="pb-sub-teks"><?= esc($sub) ?></p><?php endif; ?>
            </div>
        </div>
        <?php if (! empty($langkah)): ?>
            <ol class="pb-langkah" aria-label="Langkah pemesanan">
                <?php foreach ($label as $i => $nama): $st = $langkah[$i] ?? 'todo'; ?>
                    <?php if ($i > 0): ?><li class="garis <?= $langkah[$i] !== 'todo' ? 'nyala' : '' ?>" aria-hidden="true"></li><?php endif; ?>
                    <li class="<?= $st ?>" <?= $st === 'now' ? 'aria-current="step"' : '' ?>>
                        <span class="no"><?= $st === 'done' ? ikon('check', 14) : ($i + 1) ?></span><?= $nama ?>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
    </div>
</div>
