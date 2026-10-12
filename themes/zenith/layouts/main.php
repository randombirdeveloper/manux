<?php

declare(strict_types=1);
?>
<!DOCTYPE html>
<html lang="<?= e($currentLocale ?? 'en') ?>" class="theme-zenith" hidden>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? '') ?></title>
    <?php \App\View\Theme\StyleLoader::getInstance()->enqueue('zenith_theme_css')->enqueue('zenith_theme_js'); ?>
    <?= \App\View\Theme\StyleLoader::getInstance()->renderStyles() ?>
    <?= \App\View\Theme\StyleLoader::getInstance()->renderScripts(false) ?>
</head>
<body class="bg-gray-950 text-gray-100 min-h-screen">
    <header class="zenith-header border-b border-gray-800 p-4">
        <div class="container mx-auto flex items-center justify-between">
            <a href="/" class="text-xl font-bold text-indigo-400"><?= e(__('admin.common.default_site_name')) ?></a>
        </div>
    </header>
    <main class="container mx-auto p-4">
        <?= $content ?? '' ?>
    </main>
    <footer class="zenith-footer border-t border-gray-800 p-4 text-center text-sm text-gray-500">
        <p><?= e(__('admin.common.default_site_name')) ?></p>
    </footer>
    <?= \App\View\Theme\StyleLoader::getInstance()->renderScripts(true) ?>
</body>
</html>
