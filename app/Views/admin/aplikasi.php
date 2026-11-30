<?= $this->extend('layouts/admin') ?>

<?= $this->section('title') ?>Sambung aplikasi<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php helper('tampilan'); ?>
<header class="page-top">
    <div>
        <h1 class="page-title">Sambung aplikasi scanner</h1>
        <p class="page-sub">Hubungkan HP petugas ke server ini. Di aplikasi, buka <strong>Pengaturan server</strong>, tekan <strong>Scan QR</strong>, lalu arahkan ke kode di bawah. Alamat tidak perlu diketik.</p>
    </div>
</header>

<?php if ($lokal): ?>
    <div class="alert alert-warning" role="status">
        Halaman ini dibuka lewat <code>localhost</code>, yang tidak bisa dipakai HP. Pakai IP laptop di jaringan yang sama dengan HP
        (pilih dari daftar di bawah, atau cek dengan <code>ipconfig</code> pada baris <em>IPv4 Address</em>). Alamat yang diawali
        <code>169.254</code> artinya laptop belum tersambung ke jaringan dan tidak bisa dipakai.
    </div>
<?php endif; ?>

<div class="row g-3 align-items-start">
    <div class="col-lg-7">
        <section class="panel">
            <h2 class="h6">Alamat server</h2>
            <label class="form-label" for="alamat">Alamat yang akan dipakai aplikasi</label>
            <div class="d-flex flex-wrap gap-2">
                <input id="alamat" class="form-control" style="flex: 1 1 260px;" inputmode="url" autocomplete="off" spellcheck="false"
                       placeholder="http://192.168.43.25:8080" value="<?= esc($saran, 'attr') ?>">
                <button type="button" class="btn btn-outline-secondary" id="salin">Salin</button>
            </div>
            <p class="form-text mb-0 mt-2" id="infoAlamat">QR dibuat otomatis dari alamat ini.</p>

            <?php if ($lokal): ?>
                <div class="mt-3">
                    <p class="small fw-semibold mb-2">IP laptop yang terdeteksi</p>
                    <?php if (empty($kandidat)): ?>
                        <p class="small text-danger mb-0">Laptop belum tersambung ke jaringan mana pun. Sambungkan ke hotspot HP dulu, lalu muat ulang halaman ini.</p>
                    <?php else: ?>
                        <div class="d-flex flex-wrap gap-2">
                            <?php foreach ($kandidat as $k): ?>
                                <button type="button" class="btn btn-sm btn-outline-primary" data-alamat="http://<?= esc($k['ip'], 'attr') ?>:<?= esc($port, 'attr') ?>">
                                    <?= esc($k['nama']) ?> &middot; <?= esc($k['ip']) ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                        <p class="form-text mb-0 mt-2">Pilih yang sesuai jaringan hotspot (biasanya <em>Wi-Fi</em>). Abaikan adapter virtual seperti VirtualBox, Hyper-V, atau WSL.</p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="panel mt-3">
            <h2 class="h6">Cara menyambungkan tanpa internet (cocok untuk demo)</h2>
            <ol class="mb-0 ps-3 lh-lg">
                <li>Nyalakan <strong>hotspot di HP</strong>, lalu sambungkan laptop ke hotspot itu.</li>
                <li>Jalankan server dengan <code>php spark serve --host 0.0.0.0 --port 8080</code>.</li>
                <li>Pastikan alamat di atas sudah benar, lalu buka di browser HP. Kalau halaman web muncul, jaringan sudah benar.</li>
                <li>Di aplikasi: <strong>Pengaturan server</strong> &rarr; <strong>Scan QR</strong> &rarr; arahkan ke kode di samping.</li>
            </ol>
            <details class="mt-3">
                <summary class="text-muted" style="cursor: pointer;">HP tidak bisa membuka alamatnya?</summary>
                <p class="mt-2 mb-1 text-muted">Biasanya firewall Windows. Jalankan sekali di CMD sebagai Administrator:</p>
                <pre class="mb-0 p-2 rounded" style="background: var(--bg); white-space: pre-wrap;"><code>netsh advfirewall firewall add rule name="Tiket 8080" dir=in action=allow protocol=TCP localport=8080</code></pre>
            </details>
        </section>
    </div>

    <div class="col-lg-5">
        <section class="panel text-center">
            <h2 class="h6">QR pengaturan server</h2>
            <div id="qrKotak" class="qr-server" role="img" aria-label="Kode QR berisi alamat server"></div>
            <p class="small text-muted mb-0 mt-2" id="qrKosong" hidden>Isi alamat server dulu.</p>
            <p class="small text-muted mb-0 mt-2" id="qrTeks"></p>
        </section>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="/assets/js/qrcode.min.js"></script>
<script>
(function () {
    var input = document.getElementById('alamat');
    var kotak = document.getElementById('qrKotak');
    var kosong = document.getElementById('qrKosong');
    var teks = document.getElementById('qrTeks');
    var info = document.getElementById('infoAlamat');
    var timer = null;

    function rapikan(v) {
        v = (v || '').trim().replace(/\/+$/, '');
        if (v && !/^https?:\/\//i.test(v)) v = 'http://' + v;
        return v;
    }

    function gambar() {
        var v = rapikan(input.value);
        kotak.innerHTML = '';
        teks.textContent = '';
        var salah = v && !/^https?:\/\/[^\s\/]+(:\d+)?$/i.test(v);
        info.textContent = salah ? 'Alamat belum benar. Contoh: http://192.168.43.25:8080' : 'QR dibuat otomatis dari alamat ini.';
        info.className = 'form-text mb-0 mt-2' + (salah ? ' text-danger' : '');
        if (!v || salah) { kosong.hidden = !!salah; if (!v) kosong.hidden = false; return; }
        kosong.hidden = true;
        new QRCode(kotak, { text: v, width: 240, height: 240, correctLevel: QRCode.CorrectLevel.M });
        teks.textContent = v;
    }

    input.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(gambar, 250); });
    document.getElementById('salin').addEventListener('click', function () {
        var v = rapikan(input.value), tombol = this;
        if (!v) return;
        (navigator.clipboard ? navigator.clipboard.writeText(v) : Promise.reject()).then(function () {
            tombol.textContent = 'Tersalin';
        }, function () { input.select(); }).then(function () {
            setTimeout(function () { tombol.textContent = 'Salin'; }, 1500);
        });
    });
    document.querySelectorAll('[data-alamat]').forEach(function (b) {
        b.addEventListener('click', function () { input.value = b.dataset.alamat; gambar(); });
    });
    gambar();
})();
</script>
<?= $this->endSection() ?>
