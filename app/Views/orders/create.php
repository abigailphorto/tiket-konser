<?= $this->extend('layouts/buyer') ?>

<?= $this->section('title') ?>Pesan Tiket<?= $this->endSection() ?>

<?php // Bar bayar menempel menggantikan tab bawah di HP ?>
<?= $this->section('tanpaTab') ?>1<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
helper('tampilan');
$awal = max(1, (int) ($qtyAwal ?? 1));
?>

<?= view('partials/subhead', [
    'balik'      => '/events/' . $event['slug'],
    'balikLabel' => 'Kembali ke event',
    'judul'      => 'Checkout',
    'langkah'    => ['done', 'now', 'todo'],
], ['saveData' => false]) ?>

<div class="pb-isi">
    <?php if (session('error')): ?>
        <div class="alert alert-danger" role="alert"><?= esc(session('error')) ?></div>
    <?php endif; ?>

    <?php if ($maks < 1): ?>
        <div class="pb-kosong">
            <h2>Tiket kategori ini tidak tersedia</h2>
            <p>Kategori ini sedang habis. Kamu bisa memilih kategori lain di halaman event.</p>
            <a href="/events/<?= esc($event['slug']) ?>" class="pb-btn">Pilih kategori lain</a>
        </div>
    <?php else: ?>
        <form method="post" action="/orders" id="formPesan" class="pb-co">
            <?= csrf_field() ?>
            <input type="hidden" name="event_id" value="<?= (int) $event['id'] ?>">
            <input type="hidden" name="ticket_type_id" value="<?= (int) $type['id'] ?>">
            <input type="hidden" id="qty" value="<?= $awal ?>">

            <div class="pb-co-kiri">
                <section class="pb-kartu" aria-label="Ringkasan pesanan">
                    <div class="pb-ringkas">
                        <?= view('partials/poster', ['e' => $event, 'kelas' => 'mini'], ['saveData' => false]) ?>
                        <div class="min-w-0">
                            <div class="nama"><?= esc($event['name']) ?></div>
                            <div class="info"><?= esc(tgl_singkat($event['starts_at'])) ?> · <?= esc($event['venue']) ?>, <?= esc($event['city']) ?></div>
                        </div>
                    </div>
                    <div class="pb-jenis">
                        <div>
                            <div class="kecil">Kategori tiket</div>
                            <div class="besar"><?= esc($type['name']) ?></div>
                        </div>
                        <div class="text-end">
                            <div class="kecil">Harga per tiket</div>
                            <div class="besar"><?= rupiah($type['price']) ?></div>
                        </div>
                    </div>
                    <div class="pb-jumlah">
                        <div>
                            <div class="besar" id="qtyLabel">Jumlah tiket</div>
                            <div class="kecil">Maksimal <?= (int) $maks ?> tiket</div>
                        </div>
                        <div class="pb-step" role="group" aria-labelledby="qtyLabel">
                            <button type="button" id="kurang" aria-label="Kurangi jumlah"><?= ikon('minus', 18) ?></button>
                            <span class="q" id="qtyTampil" aria-live="polite"><?= $awal ?></span>
                            <button type="button" id="tambah" class="tambah" aria-label="Tambah jumlah"><?= ikon('plus', 18) ?></button>
                        </div>
                    </div>
                </section>

                <section class="pb-kartu" aria-labelledby="judulPemegang">
                    <h2 id="judulPemegang">Pemegang tiket</h2>
                    <p class="pb-bantu">Satu tiket berlaku untuk satu orang. Isi nama lengkap tiap pemegang tiket sesuai identitas.</p>
                    <div id="holders"></div>
                </section>
            </div>

            <aside class="pb-co-kanan">
                <div class="pb-kartu pb-bayar">
                    <h2>Rincian</h2>
                    <div class="pb-baris"><span id="rincian"><?= esc($type['name']) ?> × <?= $awal ?></span><span id="subtotal"><?= rupiah($type['price'] * $awal) ?></span></div>
                    <div class="pb-total-bar"><span>Total</span><strong id="total" aria-live="polite"><?= rupiah($type['price'] * $awal) ?></strong></div>
                    <button type="submit" class="pb-btn besar pb-desk">Lanjut ke pembayaran <?= ikon('arrow', 18) ?></button>
                    <p class="pb-catatan">Stok ditahan selama waktu pembayaran. Kalau lewat, stok dikembalikan.</p>
                </div>
            </aside>
        </form>

        <div class="pb-sticky">
            <div>
                <small>Total · <span id="qtyBar"><?= $awal ?></span> tiket</small>
                <strong id="totalBar"><?= rupiah($type['price'] * $awal) ?></strong>
            </div>
            <button type="submit" form="formPesan" class="pb-btn">Lanjut bayar <?= ikon('arrow', 18) ?></button>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<?php if ($maks >= 1): ?>
<script>
    (function () {
        var qtyEl = document.getElementById('qty');
        var box = document.getElementById('holders');
        var harga = <?= json_encode((float) $type['price']) ?>;
        var maks = <?= (int) $maks ?>;
        var nama = <?= json_encode((string) $type['name']) ?>;
        var kurang = document.getElementById('kurang');
        var tambah = document.getElementById('tambah');

        function rupiah(n) { return 'Rp ' + Math.round(n).toLocaleString('id-ID'); }
        function isi(id, teks) { var e = document.getElementById(id); if (e) { e.textContent = teks; } }

        function render() {
            var n = parseInt(qtyEl.value, 10);
            var lama = Array.prototype.map.call(box.querySelectorAll('input'), function (i) { return i.value; });
            box.innerHTML = '';
            for (var i = 0; i < n; i++) {
                box.insertAdjacentHTML('beforeend',
                    '<label class="pb-isian" for="holder-' + (i + 1) + '"><span>Nama pemegang tiket ' + (i + 1) + '</span>' +
                    '<input id="holder-' + (i + 1) + '" type="text" name="holder_names[]" maxlength="120" required autocomplete="off" placeholder="Nama lengkap"></label>');
                box.querySelectorAll('input')[i].value = lama[i] || '';
            }
            isi('qtyTampil', n); isi('qtyBar', n);
            isi('rincian', nama + ' × ' + n);
            isi('subtotal', rupiah(harga * n)); isi('total', rupiah(harga * n)); isi('totalBar', rupiah(harga * n));
            kurang.disabled = n <= 1;
            tambah.disabled = n >= maks;
        }

        kurang.addEventListener('click', function () { qtyEl.value = Math.max(1, parseInt(qtyEl.value, 10) - 1); render(); });
        tambah.addEventListener('click', function () { qtyEl.value = Math.min(maks, parseInt(qtyEl.value, 10) + 1); render(); });
        render();
    })();
</script>
<?php endif; ?>
<?= $this->endSection() ?>
