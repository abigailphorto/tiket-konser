<?= $this->extend('layouts/buyer') ?>

<?= $this->section('title') ?><?= esc($event['name']) ?><?= $this->endSection() ?>

<?php // Bar checkout menempel menggantikan tab bawah di HP ?>
<?= $this->section('tanpaTab') ?>1<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
helper('tampilan');
$reserved = $event['seating_type'] === 'reserved';
$maks     = max(1, (int) $event['max_tickets_per_user']);

$ada = false;   // ada kategori yang masih tersedia?
foreach ($ticketTypes as $t) {
    if ((int) $t['quota'] - (int) $t['reserved_count'] > 0) {
        $ada = true;
        break;
    }
}
$bisaBeli = $ada && ! $reserved;
?>

<section class="pb-dhero" aria-labelledby="judul-event">
    <svg class="pb-ring" viewBox="0 0 300 300" fill="none" aria-hidden="true" focusable="false">
        <circle cx="150" cy="150" r="140" stroke="#f58a4b" stroke-opacity=".2" stroke-width="2"/>
        <circle cx="150" cy="150" r="90" stroke="#f58a4b" stroke-opacity=".3" stroke-width="2"/>
    </svg>
    <div class="pb-dhero-in">
        <a href="/" class="pb-back"><?= ikon('back', 18) ?> Semua event</a>
        <div class="pb-dgrid">
            <?= view('partials/poster', ['e' => $event, 'lencana' => true, 'kelas' => 'pb-dposter'], ['saveData' => false]) ?>
            <div class="pb-dtext">
                <span class="pb-status <?= $ada ? '' : 'habis' ?>"><?= $ada ? 'TIKET MASIH TERSEDIA' : 'TIKET HABIS' ?></span>
                <h1 id="judul-event"><?= esc($event['name']) ?></h1>
                <ul class="pb-meta">
                    <li><?= ikon('calendar', 20) ?><span><?= esc(tgl_id($event['starts_at'])) ?></span></li>
                    <li><?= ikon('pin', 20) ?><span><?= esc($event['venue']) ?><?= ! empty($event['city']) ? ', ' . esc($event['city']) : '' ?></span></li>
                </ul>
            </div>
        </div>
    </div>
</section>

<div class="pb-dmain">
    <div class="pb-konten">
        <h2>Tentang event</h2>
        <?php if ($reserved): ?>
            <div class="alert alert-info d-flex gap-2" role="note">
                <?= ikon('user', 20) ?>
                <div>Event ini bertempat duduk. Nomor KTP (NIK) pemegang tiket wajib diisi saat pemesanan.</div>
            </div>
        <?php endif; ?>
        <p class="pb-deskripsi"><?= ! empty($event['description']) ? nl2br(esc($event['description'])) : 'Belum ada deskripsi untuk event ini.' ?></p>

        <div class="pb-venue">
            <div class="ikonbox"><?= ikon('pin', 30) ?></div>
            <div class="flex-grow-1" style="min-width:0">
                <strong><?= esc($event['venue']) ?></strong>
                <p>Denah venue dan petunjuk arah akan tampil di sini nanti.</p>
            </div>
            <span class="pb-segera">Segera hadir</span>
        </div>
    </div>

    <aside class="pb-aside" aria-labelledby="pilih-tiket">
        <div class="pb-panel" id="pilihTiket" data-maks="<?= $maks ?>" data-basis="/events/<?= esc($event['slug'], 'attr') ?>/beli/">
            <h2 id="pilih-tiket">Pilih tiket</h2>

            <?php foreach ($ticketTypes as $t): ?>
                <?php
                $sisa   = (int) $t['quota'] - (int) $t['reserved_count'];
                $kelas  = $sisa <= 0 ? 'out' : ($sisa <= 10 ? 'low' : 'ok');
                $dapat  = $sisa > 0 && ! $reserved;
                ?>
                <div class="pb-tt <?= $sisa <= 0 ? 'habis' : '' ?>" <?= $dapat ? 'data-id="' . (int) $t['id'] . '" data-harga="' . (float) $t['price'] . '" data-sisa="' . $sisa . '"' : '' ?>>
                    <div class="atas">
                        <div>
                            <div class="nama"><?= esc($t['name']) ?></div>
                            <?php if (! empty($t['description'])): ?><div class="ket"><?= esc($t['description']) ?></div><?php endif; ?>
                        </div>
                        <div class="harga"><?= rupiah($t['price']) ?></div>
                    </div>
                    <div class="bawah">
                        <?php if ($sisa <= 0): ?>
                            <span class="pb-stok out">Habis terjual</span>
                        <?php elseif ($reserved): ?>
                            <span class="pb-stok out">Segera hadir</span>
                        <?php else: ?>
                            <span class="pb-stok <?= $kelas ?>"><?= $sisa <= 10 ? 'Tinggal ' . $sisa . ' tiket' : 'Tersedia ' . $sisa . ' tiket' ?></span>
                            <div class="pb-step">
                                <button type="button" data-kurang aria-label="Kurangi tiket <?= esc($t['name'], 'attr') ?>"><?= ikon('minus', 16) ?></button>
                                <span class="q" aria-live="polite">0</span>
                                <button type="button" class="tambah" data-tambah aria-label="Tambah tiket <?= esc($t['name'], 'attr') ?>"><?= ikon('plus', 16) ?></button>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>

            <?php if (empty($ticketTypes)): ?>
                <p class="text-muted mb-0">Belum ada kategori tiket untuk event ini.</p>
            <?php endif; ?>

            <?php if ($bisaBeli): ?>
                <div class="pb-total">
                    <small data-jml>Pilih jumlah tiket</small>
                    <strong data-total>Rp 0</strong>
                    <a class="pb-btn besar mati" data-cta aria-disabled="true">Lanjut ke checkout <?= ikon('arrow', 18) ?></a>
                </div>
                <p class="pb-catatan">Satu pesanan untuk satu kategori tiket, maksimal <?= $maks ?> tiket. Masuk dengan akun Google sebelum membayar. Tiket berupa kode QR di halaman Tiket Saya.</p>
            <?php endif; ?>
        </div>
    </aside>
</div>

<?php if ($bisaBeli): ?>
    <div class="pb-sticky">
        <div><small data-jml>Pilih jumlah tiket</small><strong data-total>Rp 0</strong></div>
        <a class="pb-btn mati" data-cta aria-disabled="true">Checkout <?= ikon('arrow', 18) ?></a>
    </div>
<?php endif; ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
    var panel = document.getElementById('pilihTiket');
    if (!panel) return;
    var maks  = parseInt(panel.dataset.maks, 10) || 1;
    var basis = panel.dataset.basis;
    var baris = Array.prototype.slice.call(panel.querySelectorAll('.pb-tt[data-id]'));
    if (!baris.length) return;

    var aktif = null, jumlah = 0;

    function rp(n) { return 'Rp ' + Math.round(n).toLocaleString('id-ID'); }
    function batas(r) { return Math.min(maks, parseInt(r.dataset.sisa, 10)); }

    function gambar() {
        var terpilih = null;
        baris.forEach(function (r) {
            var on = r.dataset.id === aktif;
            var q  = on ? jumlah : 0;
            if (on) terpilih = r;
            r.classList.toggle('dipilih', on && q > 0);
            r.querySelector('.q').textContent = q;
            r.querySelector('[data-kurang]').disabled = q < 1;
            r.querySelector('[data-tambah]').disabled = q >= batas(r);
        });
        var harga = terpilih ? parseFloat(terpilih.dataset.harga) : 0;
        document.querySelectorAll('[data-total]').forEach(function (e) { e.textContent = rp(harga * jumlah); });
        document.querySelectorAll('[data-jml]').forEach(function (e) {
            e.textContent = jumlah > 0 ? 'Total · ' + jumlah + ' tiket' : 'Pilih jumlah tiket';
        });
        document.querySelectorAll('[data-cta]').forEach(function (a) {
            if (jumlah > 0 && aktif) {
                a.href = basis + aktif + '?qty=' + jumlah;
                a.removeAttribute('aria-disabled');
                a.classList.remove('mati');
            } else {
                a.removeAttribute('href');
                a.setAttribute('aria-disabled', 'true');
                a.classList.add('mati');
            }
        });
    }

    panel.addEventListener('click', function (e) {
        var b = e.target.closest('button[data-tambah], button[data-kurang]');
        if (!b) return;
        var r = b.closest('.pb-tt');
        // Satu pesanan = satu kategori: pindah kategori mengulang dari nol
        if (r.dataset.id !== aktif) { aktif = r.dataset.id; jumlah = 0; }
        if (b.hasAttribute('data-tambah')) jumlah = Math.min(jumlah + 1, batas(r));
        else jumlah = Math.max(jumlah - 1, 0);
        gambar();
    });

    // Awal: kategori tersedia pertama dipilih 1 tiket, supaya tombol langsung bisa dipakai
    aktif = baris[0].dataset.id;
    jumlah = 1;
    gambar();
})();
</script>
<?= $this->endSection() ?>
