<?= $this->extend('layouts/buyer') ?>

<?= $this->section('title') ?>Pesanan <?= esc($order['order_code']) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
helper('tampilan');
$kedaluwarsa = $expired || $order['status'] === 'expired';
$lunas       = $order['status'] === 'paid';
$menunggu    = $order['status'] === 'pending' && ! $expired;
$langkah     = ['done', 'done', $lunas ? 'done' : ($menunggu ? 'now' : 'todo')];
?>

<?= view('partials/subhead', [
    'balik'      => '/tiket-saya',
    'balikLabel' => 'Kembali ke Tiket Saya',
    'judul'      => $lunas ? 'Pembayaran berhasil' : 'Pembayaran',
    'sub'        => 'Pesanan ' . $order['order_code'],
    'langkah'    => $langkah,
], ['saveData' => false]) ?>

<div class="pb-isi">
    <?php if (session('success')): ?>
        <div class="alert alert-success" role="status"><?= esc(session('success')) ?></div>
    <?php endif; ?>
    <?php if (session('error')): ?>
        <div class="alert alert-danger" role="alert"><?= esc(session('error')) ?></div>
    <?php endif; ?>

    <div class="pb-co">
        <div class="pb-co-kiri">
            <section class="pb-kartu" aria-label="Ringkasan pesanan">
                <div class="pb-ringkas">
                    <?= view('partials/poster', ['e' => ['name' => $order['event_name'], 'starts_at' => $order['starts_at']], 'kelas' => 'mini'], ['saveData' => false]) ?>
                    <div class="min-w-0">
                        <div class="nama"><?= esc($order['event_name']) ?></div>
                        <div class="info"><?= esc(tgl_singkat($order['starts_at'])) ?> · <?= esc($order['venue']) ?>, <?= esc($order['city']) ?></div>
                    </div>
                </div>

                <div class="pb-status-baris">
                    <span class="kecil">Status</span>
                    <?php if ($kedaluwarsa): ?>
                        <span class="pb-pil abu">Kedaluwarsa</span>
                    <?php elseif ($lunas): ?>
                        <span class="pb-pil hijau">Lunas</span>
                    <?php else: ?>
                        <span class="pb-pil kuning">Menunggu pembayaran</span>
                    <?php endif; ?>
                </div>

                <div class="pb-baris"><span class="kecil">Kode pesanan</span><strong><?= esc($order['order_code']) ?></strong></div>
                <?php foreach ($items as $it): ?>
                    <div class="pb-baris">
                        <span><?= esc($it['type_name']) ?> × <?= (int) $it['quantity'] ?></span>
                        <span><?= rupiah($it['subtotal']) ?></span>
                    </div>
                <?php endforeach; ?>
                <div class="pb-total-bar"><span>Total</span><strong><?= rupiah($order['total_amount']) ?></strong></div>
            </section>

            <?php if ($menunggu): ?>
                <section class="pb-kartu" aria-labelledby="judulPemegang">
                    <h2 id="judulPemegang">Pemegang tiket</h2>
                    <ol class="pb-daftar">
                        <?php foreach ($holders as $h): ?>
                            <li><?= esc($h['holder_name']) ?></li>
                        <?php endforeach; ?>
                    </ol>
                </section>
            <?php endif; ?>

            <?php if ($lunas): ?>
                <section class="pb-kartu" aria-labelledby="judulTiket">
                    <h2 id="judulTiket">Tiket kamu</h2>
                    <?php foreach ($tickets as $t): ?>
                        <div class="pb-tiketrow">
                            <div class="min-w-0">
                                <strong><?= esc($t['holder_name']) ?></strong>
                                <small>Kode: <?= esc(substr($t['code'], 0, 8)) ?>…</small>
                            </div>
                            <span class="pb-pil <?= $t['status'] === 'valid' ? 'hijau' : 'abu' ?>"><?= $t['status'] === 'valid' ? 'Belum dipakai' : esc($t['status']) ?></span>
                        </div>
                    <?php endforeach; ?>
                </section>
            <?php endif; ?>
        </div>

        <aside class="pb-co-kanan">
            <?php if ($menunggu): ?>
                <div class="pb-kartu pb-bayar">
                    <h2>Selesaikan pembayaran</h2>
                    <div class="pb-catatan-kuning" role="note">
                        <?= ikon('clock', 20) ?>
                        <div>Bayar sebelum <strong><?= date('H:i', strtotime($order['expires_at'])) ?> WIB</strong>. Kalau lewat, stok dikembalikan.</div>
                    </div>
                    <form method="post" action="/orders/<?= esc($order['order_code']) ?>/bayar">
                        <?= csrf_field() ?>
                        <button type="submit" class="pb-btn besar">Bayar <?= rupiah($order['total_amount']) ?> (simulasi)</button>
                    </form>
                    <p class="pb-catatan">Mode demo: tombol ini menggantikan pembayaran Midtrans.</p>
                </div>
            <?php elseif ($lunas): ?>
                <div class="pb-kartu pb-bayar">
                    <h2>Tiket sudah terbit</h2>
                    <p class="pb-bantu">Buka e-tiket untuk melihat kode QR yang dipindai petugas di gate.</p>
                    <a href="/tiket-saya" class="pb-btn besar">Lihat QR tiket <?= ikon('arrow', 18) ?></a>
                </div>
            <?php else: ?>
                <div class="pb-kartu pb-bayar">
                    <?php if ($expired && $order['status'] === 'pending'): ?>
                        <h2>Waktu pembayaran habis</h2>
                        <p class="pb-bantu">Batas waktu pembayaran sudah lewat. Tekan tombol di bawah untuk mengembalikan stok.</p>
                        <form method="post" action="/orders/<?= esc($order['order_code']) ?>/bayar">
                            <?= csrf_field() ?>
                            <button type="submit" class="pb-btn besar gelap">Selesaikan pesanan kedaluwarsa</button>
                        </form>
                    <?php else: ?>
                        <h2>Pesanan kedaluwarsa</h2>
                        <p class="pb-bantu">Pesanan ini sudah tidak berlaku. Kamu bisa memesan lagi dari halaman event.</p>
                        <a href="/" class="pb-btn besar">Cari event</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </aside>
    </div>
</div>
<?= $this->endSection() ?>
