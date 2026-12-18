<?php
/**
 * Halaman galat bertema Tiket Konser (hitam + oranye).
 * Berdiri sendiri: tanpa layout, session, atau database, supaya tetap tampil
 * walau aplikasinya sedang bermasalah.
 * Data: $kode, $judul, $teks, $ikon ('cari' | 'awas'), $detail (opsional, hanya tampil di mode pengembangan).
 */
$detail = (defined('ENVIRONMENT') && ENVIRONMENT !== 'production') ? trim((string) ($detail ?? '')) : '';
$ikon   = $ikon ?? 'awas';
$path   = [
    'cari' => '<circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3M8.5 11h5"/>',
    'awas' => '<path d="M12 3l10 18H2L12 3z"/><path d="M12 10v5M12 18h.01"/>',
][$ikon];
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#0d0d0d">
    <title><?= htmlspecialchars($judul, ENT_QUOTES, 'UTF-8') ?> · Tiket Konser</title>
    <link rel="icon" href="/icons/ikon-192.png" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&family=Unbounded:wght@600;800&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 24px 20px; background: #0d0d0d; color: #fff; overflow-x: hidden; text-align: center;
               font-family: "Plus Jakarta Sans", system-ui, -apple-system, "Segoe UI", sans-serif; }
        .ring { position: fixed; right: -150px; top: -160px; width: 520px; height: 520px; pointer-events: none; }
        .merek { position: absolute; left: 20px; top: 20px; display: inline-flex; align-items: center; gap: .6rem; color: #fff; font-weight: 800; text-decoration: none; }
        .merek i { width: 34px; height: 34px; border-radius: 10px; background: #d9480f; display: grid; place-items: center; }
        main { position: relative; width: 100%; max-width: 420px; }
        .ikon { width: 64px; height: 64px; margin: 0 auto 1rem; border-radius: 50%; background: #1c1c1c; border: 1.5px solid #3a3a3a; display: grid; place-items: center; }
        .kode { margin: 0; font-family: "Unbounded", "Plus Jakarta Sans", sans-serif; font-weight: 800; font-size: clamp(4.5rem, 22vw, 7rem); line-height: 1; letter-spacing: -.03em; color: #f58a4b; }
        h1 { margin: 1rem 0 .6rem; font-size: 1.45rem; font-weight: 800; line-height: 1.3; }
        p { margin: 0 auto 1.5rem; max-width: 340px; color: #c9c9c9; line-height: 1.6; font-size: .98rem; }
        .detail { background: #1a1a1a; border: 1px solid #2c2c2c; border-radius: 12px; padding: .6rem .8rem; font-size: .78rem; color: #a8a8a8; word-break: break-word; margin: 0 auto 1.5rem; max-width: 340px; }
        .btn { display: inline-flex; align-items: center; justify-content: center; min-height: 52px; padding: 0 2rem; border-radius: 999px; background: #d9480f; color: #fff; font-weight: 800; font-size: 1rem; text-decoration: none; }
        .btn:hover { background: #b93a08; }
        .btn:focus-visible, .tautan:focus-visible { outline: 3px solid #f58a4b; outline-offset: 3px; }
        .tautan { display: block; width: max-content; margin: 1.1rem auto 0; color: #c9c9c9; font-weight: 600; font-size: .92rem; text-decoration: none; }
        .tautan:hover { color: #fff; text-decoration: underline; }
    </style>
</head>
<body>
    <svg class="ring" viewBox="0 0 300 300" fill="none" aria-hidden="true"><circle cx="150" cy="150" r="140" stroke="#f58a4b" stroke-opacity=".16" stroke-width="2"/><circle cx="150" cy="150" r="90" stroke="#f58a4b" stroke-opacity=".26" stroke-width="2"/></svg>
    <a class="merek" href="/">
        <i aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9V7a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v2a2 2 0 0 0 0 4v2a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-2a2 2 0 0 0 0-4z"/><path d="M13 5v2M13 11v2M13 17v2"/></svg></i>
        Tiket Konser
    </a>
    <main>
        <div class="ikon" aria-hidden="true"><svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="#f58a4b" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><?= $path ?></svg></div>
        <p class="kode" aria-hidden="true" style="margin:0;max-width:none;color:#f58a4b"><?= htmlspecialchars($kode, ENT_QUOTES, 'UTF-8') ?></p>
        <h1><?= htmlspecialchars($judul, ENT_QUOTES, 'UTF-8') ?></h1>
        <p><?= htmlspecialchars($teks, ENT_QUOTES, 'UTF-8') ?></p>
        <?php if ($detail !== ''): ?><div class="detail"><?= htmlspecialchars($detail, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
        <a class="btn" href="/">Kembali ke beranda</a>
        <a class="tautan" href="/tiket-saya">Lihat Tiket Saya</a>
    </main>
</body>
</html>
