<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title ?? __('components.hero.title')) ?></title>
    <link rel="stylesheet" href="/themes/default/assets/css/style.css">
</head>
<body class="bg-bg text-main">
    <nav class="navbar card--glass p-4 mb-6 flex justify--between items--center">
        <div class="flex gap--md items--center">
            <a href="/" class="text-xl text-primary text-bold"><?= __('components.navbar.brand') ?></a>
            <a href="/admin" class="btn btn--ghost btn--sm"><?= __('builder.title') ?></a>
            <a href="/admin/themes/customize" class="btn btn--ghost btn--sm"><?= __('builder.customizer') ?></a>
        </div>
        <div class="flex gap--sm items--center">
            <button type="button" id="theme-toggle" class="btn btn--ghost btn--sm">🌙</button>
            <a href="/login" class="btn btn--ghost btn--sm"><?= __('components.navbar.login') ?></a>
            <a href="/register" class="btn btn--primary btn--sm"><?= __('components.navbar.register') ?></a>
        </div>
    </nav>
    <main class="container">
        <?= $content ?>
    </main>
    <footer class="card p-6 mt-8 text-center text-sm text-muted">
        <p class="mb-0">&copy; <?= date('Y') ?> <?= __('components.navbar.brand') ?>. <?= __('components.footer.copyright') ?></p>
    </footer>
    <script type="module" src="/themes/default/assets/js/core/app.js"></script>
</body>
</html>
