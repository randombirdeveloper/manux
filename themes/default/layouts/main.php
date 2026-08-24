<?php
$settingsMgr = new \App\Settings\SettingsSchemaManager();
$siteName = (string)$settingsMgr->getSetting('site_name', __('components.navbar.brand'));
$siteDesc = (string)$settingsMgr->getSetting('site_description', '');
$siteKeywords = (string)$settingsMgr->getSetting('site_keywords', '');
$siteAuthor = (string)$settingsMgr->getSetting('site_author', '');
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= htmlspecialchars($siteDesc) ?>">
    <meta name="keywords" content="<?= htmlspecialchars($siteKeywords) ?>">
    <meta name="author" content="<?= htmlspecialchars($siteAuthor) ?>">
    <title><?= htmlspecialchars(($title ?? __('components.hero.title')) . ' | ' . $siteName) ?></title>
    <link rel="stylesheet" href="<?= htmlspecialchars(theme_asset('css/style.css', 'default')) ?>">
</head>
<body class="bg-bg text-main">
    <nav class="navbar card--glass p-4 mb-6 flex justify--between items--center">
        <div class="flex gap--md items--center">
            <a href="<?= htmlspecialchars(url('/')) ?>" class="text-xl text-primary text-bold"><?= htmlspecialchars($siteName) ?></a>
            <a href="<?= htmlspecialchars(url('/admin')) ?>" class="btn btn--ghost btn--sm"><?= __('builder.title') ?></a>
            <a href="<?= htmlspecialchars(url('/admin/themes/customize')) ?>" class="btn btn--ghost btn--sm"><?= __('builder.customizer') ?></a>
        </div>
        <div class="flex gap--sm items--center">
            <button type="button" id="theme-toggle" class="btn btn--ghost btn--sm">🌙</button>
            <a href="<?= htmlspecialchars(url('/login')) ?>" class="btn btn--ghost btn--sm"><?= __('components.navbar.login') ?></a>
            <a href="<?= htmlspecialchars(url('/register')) ?>" class="btn btn--primary btn--sm"><?= __('components.navbar.register') ?></a>
        </div>
    </nav>
    <main class="container">
        <?= $content ?>
    </main>
    <footer class="card p-6 mt-8 text-center text-sm text-muted">
        <p class="mb-0">&copy; <?= date('Y') ?> <?= htmlspecialchars($siteName) ?>. <?= __('components.footer.copyright') ?></p>
    </footer>
    <script type="module" src="<?= htmlspecialchars(theme_asset('js/core/app.js', 'default')) ?>"></script>
</body>
</html>
