<?= $this->extend('layouts/buyer') ?>

<?= $this->section('title') ?>E-Tiket <?= esc($t['holder_name']) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
helper('tampilan');
$kelas  = poster_kelas((string) $t['event_name']);
$warna  = [
    'poster-0' => ['#4f35e0', '#e8337a'], 'poster-1' => ['#0f766e', '#1e3a8a'], 'poster-2' => ['#b91c5c', '#6d28d9'],
    'poster-3' => ['#c2410c', '#7f1d1d'], 'poster-4' => ['#1d4ed8', '#0e7490'], 'poster-5' => ['#581c87', '#172554'],
];
$p      = $warna[$kelas] ?? $warna['poster-0'];
$valid  = $t['status'] === 'valid';
$used   = $t['status'] === 'used';
$void   = $t['status'] === 'void';
$nama   = (string) $t['holder_name'];
$tgl    = tgl_id($t['starts_at']);
$lokasi = $t['venue'] . ', ' . $t['city'];
?>
<div class="container et-wrap">
    <a href="/tiket-saya" class="crumb"><?= ikon('back') ?> Tiket Saya</a>

    <article class="eticket <?= $used ? 'is-used' : '' ?> <?= $void ? 'is-void' : '' ?>" aria-label="E-tiket atas nama <?= esc($nama, 'attr') ?>">
        <header class="et-head poster <?= $kelas ?>">
            <span class="et-label">E-Ticket</span>
            <h1><?= esc($t['event_name']) ?></h1>
        </header>

        <div class="et-body">
            <p class="et-proof">Tanda bukti masuk</p>
            <h2 class="et-name"><?= esc($nama) ?></h2>
            <div class="et-badges">
                <span class="tix-type"><?= esc($t['type_name']) ?></span>
                <?php if ($valid): ?><span class="tix-status ok">VALID</span>
                <?php elseif ($used): ?><span class="tix-status used">SUDAH DIPAKAI</span>
                <?php else: ?><span class="tix-status void">DIBATALKAN</span><?php endif; ?>
            </div>

            <dl class="et-info">
                <div><dt>Kategori</dt><dd><?= esc($t['type_name']) ?></dd></div>
                <div><dt>Tanggal</dt><dd><?= esc($tgl) ?></dd></div>
                <div><dt>Lokasi</dt><dd><?= esc($lokasi) ?></dd></div>
                <div><dt>Kode pesanan</dt><dd><?= esc($t['order_code']) ?></dd></div>
            </dl>
        </div>

        <div class="et-tear" aria-hidden="true"></div>

        <div class="et-qrzone">
            <?php if ($void): ?>
                <p class="tix-note mb-0">Tiket ini dibatalkan dan tidak bisa dipakai masuk.</p>
            <?php else: ?>
                <div class="tix-qr">
                    <div class="qr-box <?= $used ? 'qr-used' : '' ?>" id="qrUtama" role="img"
                         aria-label="Kode QR tiket atas nama <?= esc($nama, 'attr') ?>" data-code="<?= esc($t['code']) ?>"></div>
                    <?php if ($used): ?><span class="tix-stamp">Sudah dipakai</span><?php endif; ?>
                </div>
                <?php if ($used): ?>
                    <p class="tix-note mt-3 mb-0">Masuk pada <?= $t['used_at'] ? esc(tgl_id($t['used_at'], true, false)) : '-' ?></p>
                <?php else: ?>
                    <p class="tix-note mt-3 mb-0">Scan QR ini di pintu masuk. Satu QR hanya berlaku satu kali, jangan dibagikan ke orang lain.</p>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </article>

    <?php if ($valid): ?>
        <div class="et-actions">
            <button type="button" class="btn btn-primary btn-lg" id="btnUnduh"
                    data-id="<?= (int) $t['id'] ?>" data-code="<?= esc($t['code'], 'attr') ?>"
                    data-event="<?= esc($t['event_name'], 'attr') ?>" data-name="<?= esc($nama, 'attr') ?>"
                    data-type="<?= esc($t['type_name'], 'attr') ?>" data-date="<?= esc($tgl, 'attr') ?>"
                    data-venue="<?= esc($lokasi, 'attr') ?>" data-order="<?= esc($t['order_code'], 'attr') ?>"
                    data-p1="<?= $p[0] ?>" data-p2="<?= $p[1] ?>"
                    data-file="tiket-<?= esc(preg_replace('/[^A-Za-z0-9]+/', '-', $nama), 'attr') ?>-<?= (int) $t['id'] ?>.png">
                <?= ikon('download', 20) ?> Unduh tiket (gambar)
            </button>
            <button type="button" class="btn btn-outline-primary btn-lg" id="btnLayar"><?= ikon('eye', 20) ?> Layar penuh</button>
            <a href="/tiket-saya" class="btn btn-link">Selesai</a>
        </div>
        <p class="et-hint" id="unduhInfo" role="status" aria-live="polite"></p>
    <?php else: ?>
        <div class="et-actions"><a href="/tiket-saya" class="btn btn-outline-primary btn-lg">Kembali ke Tiket Saya</a></div>
    <?php endif; ?>
</div>

<!-- QR layar penuh untuk di gate -->
<div class="modal fade" id="qrModal" tabindex="-1" aria-labelledby="qrModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content tix-modal">
            <div class="modal-body text-center">
                <p class="tix-modal-type"><?= esc($t['type_name']) ?></p>
                <h2 class="h5 mb-3" id="qrModalLabel"><?= esc($nama) ?></h2>
                <div class="qr-big" id="qrBig" role="img" aria-label="Kode QR besar"></div>
                <p class="tix-note mt-3 mb-3">Naikkan kecerahan layar, lalu perlihatkan ke petugas.</p>
                <button type="button" class="btn btn-outline-secondary w-100" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
    (function () {
        var CSRF = { name: <?= json_encode(csrf_token()) ?>, value: <?= json_encode(csrf_hash()) ?> };
        var FONT = "'Plus Jakarta Sans', 'Segoe UI', Arial, sans-serif";

        // QR di halaman: isi QR hanya kode acak tiket
        var utama = document.getElementById('qrUtama');
        if (utama) {
            new QRCode(utama, { text: utama.dataset.code, width: 220, height: 220, correctLevel: QRCode.CorrectLevel.M });
        }

        function catatUnduh(id) {
            try {
                var fd = new FormData();
                fd.append(CSRF.name, CSRF.value);
                fetch('/tiket-saya/' + id + '/unduh', { method: 'POST', body: fd, credentials: 'same-origin', keepalive: true }).catch(function () {});
            } catch (e) {}
        }

        // Bungkus teks ke beberapa baris sesuai lebar
        var ukur = document.createElement('canvas').getContext('2d');
        function bungkus(teks, font, lebar, maks) {
            ukur.font = font;
            var kata = String(teks).split(/\s+/), baris = [], cur = '';
            kata.forEach(function (k) {
                var t = cur ? cur + ' ' + k : k;
                if (ukur.measureText(t).width > lebar && cur) { baris.push(cur); cur = k; } else { cur = t; }
            });
            if (cur) { baris.push(cur); }
            return maks ? baris.slice(0, maks) : baris;
        }

        // Gambar tiket lengkap (header event, data pemegang, QR) sebagai PNG
        function buatGambar(d) {
            var W = 1080, P = 80, isi = W - P * 2;
            var fEv = '800 64px ' + FONT, fNama = '800 58px ' + FONT, fLab = '700 26px ' + FONT, fVal = '600 36px ' + FONT, fKecil = '500 28px ' + FONT;

            var evL = bungkus(d.event, fEv, isi, 3);
            var namaL = bungkus(d.name, fNama, isi, 3);
            var info = [['KATEGORI', d.type], ['TANGGAL', d.date], ['LOKASI', d.venue], ['KODE PESANAN', d.order]].map(function (r) {
                return { lab: r[0], baris: bungkus(r[1], fVal, isi, 3) };
            });

            var hHead = 90 + 40 + evL.length * 78 + 40;
            var qr = 560;
            var H = 4000;   // kanvas sementara, dipotong sesuai isi di akhir

            var c = document.createElement('canvas');
            c.width = W; c.height = H;
            var x = c.getContext('2d');
            x.fillStyle = '#ffffff'; x.fillRect(0, 0, W, H);

            // Header gradasi
            var g = x.createLinearGradient(0, 0, W, hHead);
            g.addColorStop(0, d.p1); g.addColorStop(1, d.p2);
            x.fillStyle = g; x.fillRect(0, 0, W, hHead);
            x.textBaseline = 'alphabetic'; x.fillStyle = 'rgba(255,255,255,.85)'; x.font = fLab;
            if ('letterSpacing' in x) { x.letterSpacing = '6px'; }
            x.fillText('E-TICKET', P, 90);
            if ('letterSpacing' in x) { x.letterSpacing = '0px'; }
            x.fillStyle = '#fff'; x.font = fEv;
            evL.forEach(function (l, i) { x.fillText(l, P, 90 + 40 + 64 + i * 78); });

            // Nama pemegang
            var y = hHead + 70;
            x.fillStyle = '#5b5d78'; x.font = fLab;
            if ('letterSpacing' in x) { x.letterSpacing = '3px'; }
            x.fillText('TANDA BUKTI MASUK', P, y);
            if ('letterSpacing' in x) { x.letterSpacing = '0px'; }
            y += 34 + 24;
            x.fillStyle = '#14142b'; x.font = fNama;
            namaL.forEach(function (l) { y += 58; x.fillText(l, P, y); y += 12; });

            // Lencana kategori + VALID
            y += 12;
            x.font = '800 28px ' + FONT;
            var t1 = d.type, w1 = x.measureText(t1).width + 44;
            x.fillStyle = '#eeebff'; rr(x, P, y, w1, 52, 26); x.fill();
            x.fillStyle = '#3b25b8'; x.fillText(t1, P + 22, y + 36);
            var w2 = x.measureText('VALID').width + 44;
            x.fillStyle = '#dcfce7'; rr(x, P + w1 + 16, y, w2, 52, 26); x.fill();
            x.fillStyle = '#14532d'; x.fillText('VALID', P + w1 + 16 + 22, y + 36);
            y += 52 + 50;

            // Info
            info.forEach(function (r) {
                x.fillStyle = '#5b5d78'; x.font = fLab; x.fillText(r.lab, P, y);
                y += 48;
                x.fillStyle = '#14142b'; x.font = fVal;
                r.baris.forEach(function (l, i) { if (i > 0) { y += 48; } x.fillText(l, P, y); });
                y += 62;
            });

            // Garis sobekan
            y += 20;
            x.strokeStyle = '#cfd2e4'; x.lineWidth = 3; x.setLineDash([16, 12]);
            x.beginPath(); x.moveTo(P, y); x.lineTo(W - P, y); x.stroke(); x.setLineDash([]);
            y += 70;

            // QR
            var src = d.qrCanvas, pad = 28;
            x.strokeStyle = '#e3e3ee'; x.lineWidth = 3; x.fillStyle = '#fff';
            rr(x, (W - qr - pad * 2) / 2, y - pad, qr + pad * 2, qr + pad * 2, 28); x.fill(); x.stroke();
            x.imageSmoothingEnabled = false;
            x.drawImage(src, (W - qr) / 2, y, qr, qr);
            y += qr + pad + 48;

            x.fillStyle = '#5b5d78'; x.font = fKecil; x.textAlign = 'center';
            x.fillText('Scan QR ini di pintu masuk. Satu QR hanya berlaku satu kali.', W / 2, y);
            x.fillText('Jangan dibagikan ke orang lain.', W / 2, y + 40);
            x.textAlign = 'left';

            // Potong kanvas sesuai isi
            var akhir = y + 40 + 70;
            var hasil = document.createElement('canvas');
            hasil.width = W; hasil.height = akhir;
            hasil.getContext('2d').drawImage(c, 0, 0, W, akhir, 0, 0, W, akhir);
            return hasil;
        }

        function rr(ctx, x, y, w, h, r) {
            ctx.beginPath();
            ctx.moveTo(x + r, y); ctx.lineTo(x + w - r, y); ctx.quadraticCurveTo(x + w, y, x + w, y + r);
            ctx.lineTo(x + w, y + h - r); ctx.quadraticCurveTo(x + w, y + h, x + w - r, y + h);
            ctx.lineTo(x + r, y + h); ctx.quadraticCurveTo(x, y + h, x, y + h - r);
            ctx.lineTo(x, y + r); ctx.quadraticCurveTo(x, y, x + r, y); ctx.closePath();
        }

        var btn = document.getElementById('btnUnduh');
        var info = document.getElementById('unduhInfo');
        if (btn) {
            btn.addEventListener('click', function () {
                var d = btn.dataset;
                btn.disabled = true;
                info.textContent = 'Menyiapkan gambar tiket…';

                // Pastikan font sudah siap sebelum digambar (maks. 1,5 detik)
                var siap = (document.fonts && document.fonts.load)
                    ? Promise.race([Promise.all([document.fonts.load('800 40px "Plus Jakarta Sans"'), document.fonts.load('600 30px "Plus Jakarta Sans"')]), new Promise(function (r) { setTimeout(r, 1500); })])
                    : Promise.resolve();

                siap.then(function () {
                    var tmp = document.createElement('div');
                    tmp.style.cssText = 'position:fixed;left:-9999px;top:0;';
                    document.body.appendChild(tmp);
                    new QRCode(tmp, { text: d.code, width: 560, height: 560, correctLevel: QRCode.CorrectLevel.M });
                    var qrCanvas = tmp.querySelector('canvas');
                    var c = buatGambar({ event: d.event, name: d.name, type: d.type, date: d.date, venue: d.venue, order: d.order, p1: d.p1, p2: d.p2, qrCanvas: qrCanvas });
                    document.body.removeChild(tmp);

                    c.toBlob(function (blob) {
                        var a = document.createElement('a');
                        a.href = URL.createObjectURL(blob);
                        a.download = d.file;
                        document.body.appendChild(a);
                        a.click();
                        setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 1000);
                        catatUnduh(d.id);
                        info.textContent = 'Tiket tersimpan. Cek folder unduhan atau galeri di HP kamu.';
                        btn.disabled = false;
                    }, 'image/png');
                }).catch(function () {
                    info.textContent = 'Gagal membuat gambar. Coba lagi, atau pakai tombol Layar penuh.';
                    btn.disabled = false;
                });
            });
        }

        // QR layar penuh (besar, latar putih, layar dijaga tetap menyala)
        var layar = document.getElementById('btnLayar');
        if (layar) {
            var modalEl = document.getElementById('qrModal'), big = document.getElementById('qrBig'), wake = null;
            layar.addEventListener('click', function () {
                big.innerHTML = '';
                var ukuran = Math.min(300, Math.floor(window.innerWidth * 0.72));
                new QRCode(big, { text: utama.dataset.code, width: ukuran, height: ukuran, correctLevel: QRCode.CorrectLevel.M });
                bootstrap.Modal.getOrCreateInstance(modalEl).show();
                try { if (navigator.wakeLock) { navigator.wakeLock.request('screen').then(function (w) { wake = w; }).catch(function () {}); } } catch (e) {}
            });
            modalEl.addEventListener('hidden.bs.modal', function () {
                big.innerHTML = '';
                if (wake) { try { wake.release(); } catch (e) {} wake = null; }
            });
        }
    })();
</script>
<?= $this->endSection() ?>
