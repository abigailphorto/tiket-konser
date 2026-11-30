/* Dashboard live: mengambil JSON berkala lalu menggambar angka, grafik, dan daftar scan. */
(function () {
    'use strict';

    var root = document.getElementById('live');
    if (!root) return;

    var url = root.dataset.url;
    var jeda = Math.max(3, parseInt(root.dataset.interval || '5', 10)) * 1000;
    var KELILING = 2 * Math.PI * 54;
    var nf = new Intl.NumberFormat('id-ID');
    var timer = null;
    var gagalBeruntun = 0;
    var terakhirMasuk = null;
    var berhenti = false;

    function $(id) { return document.getElementById(id); }
    function el(tag, cls, text) {
        var e = document.createElement(tag);
        if (cls) e.className = cls;
        if (text !== undefined && text !== null) e.textContent = text;
        return e;
    }
    function kosongkan(n) { while (n.firstChild) n.removeChild(n.firstChild); }
    function teks(id, v) { var n = $(id); if (n && n.textContent !== String(v)) n.textContent = v; }
    function rp(n) { return 'Rp ' + nf.format(Math.round(n)); }

    function status(state, pesan) {
        var p = $('live-status');
        if (!p) return;
        p.setAttribute('data-state', state);
        teks('live-status-text', pesan);
    }

    function barItem(nama, nilai, total, ketKanan) {
        var persen = total > 0 ? Math.min(100, Math.round(nilai / total * 100)) : 0;
        var li = el('li', 'bar-item');
        var atas = el('div', 'bar-top');
        atas.appendChild(el('span', 'bar-name', nama));
        atas.appendChild(el('span', 'bar-val', ketKanan));
        li.appendChild(atas);
        var track = el('div', 'bar-track');
        var isi = el('div', 'bar-fill');
        isi.style.width = persen + '%';
        track.appendChild(isi);
        li.appendChild(track);
        return li;
    }

    function gambar(d) {
        var t = d.totals;

        teks('v-persen', Math.round(t.persen) + '%');
        teks('v-masuk', nf.format(t.masuk));
        teks('v-terjual', nf.format(t.terjual));
        teks('v-belum', nf.format(t.belum));
        teks('v-pace', String(t.pace).replace('.', ','));
        teks('v-ditolak', nf.format(t.ditolak));
        $('ring-bar').setAttribute('stroke-dasharray', (Math.min(100, t.persen) / 100 * KELILING).toFixed(1) + ' ' + KELILING.toFixed(1));

        if (t.pendapatan !== undefined) {
            $('card-pendapatan').hidden = false;
            teks('v-pendapatan', rp(t.pendapatan));
            teks('v-pending', nf.format(t.pending || 0));
        }

        // Per kategori
        var lt = $('list-types'); kosongkan(lt);
        d.types.forEach(function (x) {
            lt.appendChild(barItem(x.name, x.masuk, x.terjual, nf.format(x.masuk) + ' / ' + nf.format(x.terjual)));
        });
        if (!d.types.length) lt.appendChild(el('li', 'empty', 'Belum ada kategori.'));

        // Per gate
        var lg = $('list-gates'); kosongkan(lg);
        var totalGate = d.gates.reduce(function (a, g) { return a + g.jumlah; }, 0);
        d.gates.forEach(function (g) {
            lg.appendChild(barItem(g.gate, g.jumlah, totalGate, nf.format(g.jumlah) + ' orang'));
        });
        if (!d.gates.length) lg.appendChild(el('li', 'empty', 'Belum ada yang masuk.'));

        // Per jam
        var ch = $('chart-hours'); kosongkan(ch);
        var maks = d.hours.reduce(function (a, h) { return Math.max(a, h.jumlah); }, 0);
        d.hours.forEach(function (h) {
            var kol = el('div', 'col-bar');
            var track = el('div', 'col-track');
            track.appendChild(el('span', 'col-val', h.jumlah ? nf.format(h.jumlah) : ''));
            var spacer = el('div', 'col-spacer');
            spacer.style.flex = Math.max(0, maks - h.jumlah) + ' 1 0';
            var batang = el('div', 'col-fill');
            batang.style.flex = h.jumlah + ' 1 0';
            track.appendChild(spacer);
            track.appendChild(batang);
            kol.appendChild(track);
            kol.appendChild(el('span', 'col-lab', h.label));
            ch.appendChild(kol);
        });
        if (!d.hours.length) ch.appendChild(el('p', 'empty', 'Belum ada yang masuk.'));

        // Scan terbaru
        var lr = $('list-recent'); kosongkan(lr);
        d.recent.forEach(function (r) {
            var li = el('li', 'feed-item');
            li.appendChild(el('time', 'feed-time', r.waktu));
            var tengah = el('div', 'feed-main');
            tengah.appendChild(el('strong', null, r.nama === '-' ? 'Kode tidak dikenal' : r.nama));
            var sub = [r.kategori, r.gate, r.petugas].filter(function (x) { return x && x !== '-'; }).join(' · ');
            if (sub) tengah.appendChild(el('span', 'feed-sub', sub));
            li.appendChild(tengah);
            li.appendChild(el('span', 'res res-' + r.nada, r.label));
            lr.appendChild(li);
        });
        if (!d.recent.length) lr.appendChild(el('li', 'empty', 'Belum ada scan.'));

        // Pengumuman ringkas untuk pembaca layar, hanya saat jumlah berubah
        if (terakhirMasuk !== null && t.masuk !== terakhirMasuk) {
            teks('live-sr', t.masuk + ' dari ' + t.terjual + ' tiket sudah masuk.');
        }
        terakhirMasuk = t.masuk;

        status('ok', 'Live · ' + d.diperbarui);
    }

    function ambil() {
        clearTimeout(timer);
        if (document.hidden) { timer = setTimeout(ambil, jeda); return; }

        fetch(url, { headers: { 'Accept': 'application/json' }, cache: 'no-store', credentials: 'same-origin' })
            .then(function (r) {
                if (r.redirected || r.status === 401 || r.status === 403) throw new Error('sesi');
                if (!r.ok) throw new Error('http');
                return r.json();
            })
            .then(function (d) { gagalBeruntun = 0; gambar(d); })
            .catch(function (e) {
                gagalBeruntun++;
                if (e && e.message === 'sesi') {
                    berhenti = true;
                    status('bad', 'Sesi berakhir. Muat ulang halaman.');
                    return;
                }
                status('bad', 'Terputus, mencoba lagi…');
            })
            .then(function () {
                if (!berhenti) {
                    timer = setTimeout(ambil, gagalBeruntun > 0 ? Math.min(30000, jeda * (1 + gagalBeruntun)) : jeda);
                }
            });
    }

    document.addEventListener('visibilitychange', function () { if (!document.hidden) ambil(); });

    // Layar penuh untuk ditayangkan di TV / proyektor
    var btn = $('btn-full');
    if (btn) {
        btn.addEventListener('click', function () {
            var aktif = document.body.classList.toggle('live-full');
            btn.textContent = aktif ? 'Keluar layar penuh' : 'Layar penuh';
            if (aktif && document.documentElement.requestFullscreen) {
                document.documentElement.requestFullscreen().catch(function () {});
            } else if (!aktif && document.fullscreenElement && document.exitFullscreen) {
                document.exitFullscreen().catch(function () {});
            }
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && document.body.classList.contains('live-full')) {
                document.body.classList.remove('live-full');
                btn.textContent = 'Layar penuh';
            }
        });
    }

    ambil();
})();
