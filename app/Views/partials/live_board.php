<?php /* Papan statistik live. Diisi oleh public/assets/js/live.js lewat JSON. */ ?>
<div class="live-board" id="live-board">
    <div class="visually-hidden" role="status" aria-live="polite" id="live-sr"></div>

    <div class="live-row">
        <section class="live-card live-hero" aria-labelledby="lh-judul">
            <h2 id="lh-judul" class="live-label">Progres check-in</h2>
            <div class="ring-wrap">
                <svg class="ring" viewBox="0 0 120 120" role="img" aria-label="Lingkaran progres check-in">
                    <circle class="ring-bg" cx="60" cy="60" r="54"/>
                    <circle id="ring-bar" class="ring-bar" cx="60" cy="60" r="54" transform="rotate(-90 60 60)" stroke-dasharray="0 339.3"/>
                </svg>
                <div class="ring-text"><strong id="v-persen">0%</strong><span>sudah masuk</span></div>
            </div>
            <p class="live-big"><span id="v-masuk">0</span><small> / <span id="v-terjual">0</span> tiket</small></p>
        </section>

        <div class="live-stats">
            <div class="live-card stat"><span class="live-label">Belum masuk</span><strong id="v-belum">0</strong></div>
            <div class="live-card stat"><span class="live-label">Kecepatan masuk</span><strong><span id="v-pace">0</span><small> orang/menit</small></strong><span class="stat-note">rata-rata 10 menit terakhir</span></div>
            <div class="live-card stat"><span class="live-label">Scan ditolak</span><strong id="v-ditolak">0</strong><span class="stat-note">kode salah, sudah dipakai, dll.</span></div>
            <div class="live-card stat" id="card-pendapatan" hidden><span class="live-label">Pendapatan</span><strong class="money" id="v-pendapatan">Rp 0</strong><span class="stat-note"><span id="v-pending">0</span> pesanan menunggu bayar</span></div>
        </div>
    </div>

    <div class="live-row live-row-3">
        <section class="live-card" aria-labelledby="lt-judul">
            <h2 id="lt-judul" class="live-label">Per kategori tiket</h2>
            <ul class="bars" id="list-types"></ul>
        </section>
        <section class="live-card" aria-labelledby="lg-judul">
            <h2 id="lg-judul" class="live-label">Per gate</h2>
            <ul class="bars" id="list-gates"></ul>
        </section>
        <section class="live-card" aria-labelledby="lj-judul">
            <h2 id="lj-judul" class="live-label">Masuk per jam</h2>
            <div class="chart" id="chart-hours" role="img" aria-label="Grafik jumlah orang masuk per jam"></div>
        </section>
    </div>

    <section class="live-card" aria-labelledby="lr-judul">
        <h2 id="lr-judul" class="live-label">Scan terbaru</h2>
        <ul class="feed" id="list-recent"></ul>
    </section>
</div>
