<?php helper(['url', 'tampilan']); ?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title><?= esc($title ?? 'Masuk Admin') ?> · Tiket Konser</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="/assets/css/app.css" rel="stylesheet">
</head>
<body>
    <main class="auth-wrap">
        <div class="auth-card">
            <div class="text-center mb-4">
                <a class="brand mb-3" href="/">
                    <span class="brand-mark"><?= ikon('ticket', 20) ?></span>
                    Tiket Konser
                </a>
                <h1 class="h4 mb-2">Masuk Admin EO</h1>
                <p class="text-muted mb-0">Kelola event, kategori tiket, dan petugas gate.</p>
            </div>

            <form method="post" action="/admin/login" class="panel">
                <?php if (session('error')): ?>
                    <div class="alert alert-danger" role="alert"><?= esc(session('error')) ?></div>
                <?php endif; ?>
                <div class="mb-3">
                    <label class="form-label" for="email">Email</label>
                    <input id="email" type="email" name="email" class="form-control" required autofocus
                           autocomplete="username" inputmode="email"
                           value="<?= esc(session('email') ?? '') ?>">
                </div>
                <div class="mb-4">
                    <label class="form-label" for="password">Password</label>
                    <div class="input-group">
                        <input id="password" type="password" name="password" class="form-control" required autocomplete="current-password">
                        <button type="button" class="btn btn-outline-secondary" id="lihat-sandi" aria-controls="password" aria-pressed="false">Tampilkan</button>
                    </div>
                </div>
                <button class="btn btn-primary btn-lg w-100">Masuk</button>
            </form>

            <p class="text-center mt-4 mb-0"><a href="/" class="crumb mb-0"><?= ikon('back') ?> Kembali ke situs</a></p>
        </div>
    </main>

    <script>
        (function () {
            const btn = document.getElementById('lihat-sandi');
            const input = document.getElementById('password');
            btn.addEventListener('click', function () {
                const tampil = input.type === 'password';
                input.type = tampil ? 'text' : 'password';
                btn.textContent = tampil ? 'Sembunyikan' : 'Tampilkan';
                btn.setAttribute('aria-pressed', tampil ? 'true' : 'false');
            });
        })();
    </script>
</body>
</html>
