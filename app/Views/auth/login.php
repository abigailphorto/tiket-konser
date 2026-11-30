<?php helper(['url', 'tampilan']); ?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($title ?? 'Masuk') ?> · Tiket Konser</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="/assets/css/app.css" rel="stylesheet">
    <?php if ($clientId !== ''): ?>
        <script src="https://accounts.google.com/gsi/client" async></script>
    <?php endif; ?>
</head>
<body>
    <main class="auth-wrap">
        <div class="auth-card">
            <div class="text-center mb-4">
                <a class="brand mb-3" href="/">
                    <span class="brand-mark"><?= ikon('ticket', 20) ?></span>
                    Tiket Konser
                </a>
                <h1 class="h4 mb-2">Masuk untuk membeli tiket</h1>
                <p class="text-muted mb-0">Gunakan akun Google kamu. Tidak perlu membuat password.</p>
            </div>

            <div class="panel text-center">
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
                         data-text="signin_with" data-shape="rectangular" data-logo_alignment="left"></div>
                    <?php if ($demo): ?>
                        <p class="text-muted small mt-3 mb-0">
                            Dev: daftarkan redirect URI <code><?= esc($loginUri) ?></code> di Google Cloud Console.
                        </p>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="alert alert-warning text-start mb-0" role="alert">
                        <code>GOOGLE_CLIENT_ID</code> belum diisi di file <code>.env</code>, jadi tombol Google belum bisa tampil.
                    </div>
                <?php endif; ?>

                <?php if ($demo): ?>
                    <hr>
                    <form method="post" action="/masuk/demo">
                        <button class="btn btn-outline-secondary w-100">Masuk sebagai pembeli contoh (mode pengembangan)</button>
                    </form>
                <?php endif; ?>
            </div>

            <p class="text-center mt-4 mb-0"><a href="/" class="crumb mb-0"><?= ikon('back') ?> Kembali ke situs</a></p>
        </div>
    </main>
</body>
</html>
