/*
 * Cari, saring, dan urutkan tabel kecil di halaman admin (tanpa muat ulang halaman).
 * Pakai pada <table data-tabel>:
 *   data-cari="Cari nama event"                            -> kolom pencarian (mencari di seluruh isi baris)
 *   data-filter='[{"attr":"status","label":"Semua status","opsi":{"published":"Terbit","draft":"Draft"}}]'
 *                                                          -> pilihan saring; nilai dibaca dari atribut data-<attr> pada <tr>
 *   <th data-urut="teks|angka">                            -> header bisa diklik untuk mengurutkan
 *   <td data-v="...">                                      -> nilai pengurutan (kalau beda dari teks yang tampil)
 */
(function () {
    'use strict';

    function nilai(td) { return td.dataset.v !== undefined ? td.dataset.v : td.textContent.trim(); }

    function init(tbl) {
        var head = tbl.tHead && tbl.tHead.rows[0];
        var body = tbl.tBodies[0];
        if (!head || !body) { return; }
        var jmlKolom = head.cells.length;
        var rows = Array.prototype.filter.call(body.rows, function (r) { return r.cells.length === jmlKolom; });
        if (rows.length === 0) { return; }
        rows.forEach(function (r, i) { r._awal = i; });

        var kosong = document.createElement('tr');
        kosong.hidden = true;
        kosong.innerHTML = '<td colspan="' + jmlKolom + '" class="text-muted">Tidak ada data yang cocok.</td>';
        body.appendChild(kosong);

        var state = { q: '', filter: {}, kolom: -1, arah: 'asc' };
        var info = null;

        function terapkan() {
            var tampil = 0;
            rows.forEach(function (r) {
                var ok = state.q === '' || r.textContent.toLowerCase().indexOf(state.q) !== -1;
                if (ok) {
                    Object.keys(state.filter).forEach(function (a) {
                        if (state.filter[a] !== '' && r.dataset[a] !== state.filter[a]) { ok = false; }
                    });
                }
                r.hidden = !ok;
                if (ok) { tampil++; }
            });
            kosong.hidden = tampil > 0;
            if (info) { info.textContent = 'Menampilkan ' + tampil + ' dari ' + rows.length; }
        }

        function urutkan() {
            var tipe = head.cells[state.kolom].dataset.urut;
            var kali = state.arah === 'asc' ? 1 : -1;
            var idx = state.kolom;
            var sorted = rows.slice().sort(function (a, b) {
                var x = nilai(a.cells[idx]), y = nilai(b.cells[idx]), h;
                if (tipe === 'angka') { h = (parseFloat(x) || 0) - (parseFloat(y) || 0); }
                else { h = x.localeCompare(y, 'id', { numeric: true, sensitivity: 'base' }); }
                return h !== 0 ? h * kali : a._awal - b._awal;
            });
            sorted.forEach(function (r) { body.insertBefore(r, kosong); });
            Array.prototype.forEach.call(head.cells, function (th, i) {
                if (th.dataset.urut) { th.setAttribute('aria-sort', i === state.kolom ? (state.arah === 'asc' ? 'ascending' : 'descending') : 'none'); }
            });
        }

        // Header yang bisa diurutkan
        Array.prototype.forEach.call(head.cells, function (th, i) {
            if (!th.dataset.urut) { return; }
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'th-sort';
            btn.innerHTML = th.innerHTML + '<span class="th-arrow" aria-hidden="true"></span>';
            th.innerHTML = '';
            th.appendChild(btn);
            th.setAttribute('aria-sort', 'none');
            btn.addEventListener('click', function () {
                state.arah = (state.kolom === i && state.arah === 'asc') ? 'desc' : 'asc';
                state.kolom = i;
                urutkan();
            });
        });

        // Kolom cari + saring
        var filters = [];
        try { filters = JSON.parse(tbl.dataset.filter || '[]'); } catch (e) { filters = []; }
        if (tbl.dataset.cari || filters.length) {
            var tools = document.createElement('div');
            tools.className = 'tbl-tools';
            if (tbl.dataset.cari) {
                var inp = document.createElement('input');
                inp.type = 'search';
                inp.className = 'form-control';
                inp.placeholder = tbl.dataset.cari;
                inp.setAttribute('aria-label', tbl.dataset.cari);
                inp.autocomplete = 'off';
                inp.addEventListener('input', function () { state.q = inp.value.trim().toLowerCase(); terapkan(); });
                tools.appendChild(inp);
            }
            filters.forEach(function (f) {
                var sel = document.createElement('select');
                sel.className = 'form-select';
                sel.setAttribute('aria-label', f.label);
                var o = document.createElement('option');
                o.value = ''; o.textContent = f.label; sel.appendChild(o);
                Object.keys(f.opsi).forEach(function (k) {
                    var op = document.createElement('option');
                    op.value = k; op.textContent = f.opsi[k]; sel.appendChild(op);
                });
                sel.addEventListener('change', function () { state.filter[f.attr] = sel.value; terapkan(); });
                tools.appendChild(sel);
            });
            info = document.createElement('span');
            info.className = 'tbl-info';
            info.setAttribute('aria-live', 'polite');
            tools.appendChild(info);
            var pembungkus = tbl.closest('.table-responsive') || tbl;
            pembungkus.parentNode.insertBefore(tools, pembungkus);
            terapkan();
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('table[data-tabel]').forEach(init);
    });
})();
