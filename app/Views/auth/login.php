<?php helper(['url', 'tampilan']); ?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($title ?? 'Masuk') ?> · Tiket Konser</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Unbounded:wght@600;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <meta name="theme-color" content="#0d0d0d">
    <link href="/assets/css/app.css" rel="stylesheet">
    <link href="/assets/css/pembeli.css" rel="stylesheet">
    <?php if ($clientId !== ''): ?>
        <script src="https://accounts.google.com/gsi/client" async></script>
    <?php endif; ?>
</head>
<body class="pb-login-body">
    <main class="pb-login">
        <svg class="pb-ring" viewBox="0 0 300 300" fill="none" aria-hidden="true"><circle cx="150" cy="150" r="140" stroke="#f58a4b" stroke-opacity=".16" stroke-width="2"/><circle cx="150" cy="150" r="90" stroke="#f58a4b" stroke-opacity=".26" stroke-width="2"/></svg>
        <div class="pb-login-in">
            <a class="pb-brand" href="/">
                <span class="pb-mark"><?= ikon('ticket', 20) ?></span>
                Tiket Konser
            </a>
            <h1 class="pb-judul">Masuk untuk<br>membeli tiket</h1>
            <p class="pb-login-lead">Gunakan akun Google kamu. Tidak perlu membuat password.</p>

            <div class="pb-login-kartu">
                <?php if (session('error')): ?>
                    <div class="alert alert-danger text-start" role="alert"><?= esc(session('error')) ?></div>
                <?php endif; ?>

                <?php if ($clientId !== ''): ?>
                    <div id="g_id_onload"
                         data-client_id="<?= esc($clientId, 'attr') ?>"
                         data-login_uri="<?= esc($loginUri, 'attr') ?>"
                         data-ux_mode="redirect"
                         data-auto_prompt="false"></div>
                    <div class="g_id_signin d-flex justify-content-center"
                         data-type="standard" data-size="large" data-theme="outline"
                         data-text="signin_with" data-shape="pill" data-logo_alignment="left"></div>
                    <?php if ($demo): ?>
                        <p class="pb-bantu mt-3 mb-0">
                            Dev: daftarkan redirect URI <code><?= esc($loginUri) ?></code> di Google Cloud Console.
                        </p>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="alert alert-warning text-start mb-0" role="alert">
                        <code>GOOGLE_CLIENT_ID</code> belum diisi di file <code>.env</code>, jadi tombol Google belum bisa tampil.
                    </div>
                <?php endif; ?>

                <?php if ($demo): ?>
                    <form method="post" action="/masuk/demo" class="mt-3">
                        <button class="pb-btn besar gelap">Masuk sebagai pembeli contoh (mode pengembangan)</button>
                    </form>
                <?php endif; ?>
            </div>

            <p class="pb-login-balik"><a href="/"><?= ikon('back', 16) ?> Kembali ke situs</a></p>
        </div>
    </main>
</body>
</html>
