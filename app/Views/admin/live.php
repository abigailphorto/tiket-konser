<?= $this->extend('layouts/admin') ?>

<?= $this->section('title') ?>Live: <?= esc($event['name']) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php helper('tampilan'); ?>
<div id="live" data-url="<?= esc($dataUrl, 'attr') ?>" data-interval="5">
    <div class="live-top page-top">
        <div>
            <h1 class="page-title"><?= esc($event['name']) ?></h1>
            <p class="page-sub"><?= esc($event['venue']) ?>, <?= esc($event['city'] ?? '') ?> &middot; <?= esc(tgl_id($event['starts_at'])) ?></p>
        </div>
        <div class="live-tools">
            <span class="live-pill" id="live-status" data-state="wait"><span class="dot" aria-hidden="true"></span><span id="live-status-text">Memuat…</span></span>
            <button type="button" class="btn btn-outline-secondary btn-sm" id="btn-full">Layar penuh</button>
            <a class="btn btn-outline-primary btn-sm live-hide-full" href="/admin/events/<?= (int) $event['id'] ?>/laporan">Laporan</a>
        </div>
    </div>

    <?= $this->include('partials/live_board') ?>

    <noscript><div class="alert alert-warning mt-3">Aktifkan JavaScript supaya angka diperbarui otomatis.</div></noscript>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="/assets/js/live.js" defer></script>
<?= $this->endSection() ?>
