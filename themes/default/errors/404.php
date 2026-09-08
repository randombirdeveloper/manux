<?php

declare(strict_types=1);

$currentLocale = (string)($_GET['lang'] ?? ($_SESSION['locale'] ?? 'en'));
$siteTitle = strtoupper((string)(defined('APP_NAME') ? APP_NAME : 'Manux'));
$resolvedTitle = (string)($pageTitle ?? __('messages.not_found_404'));
$resolvedContent = (string)($pageContent ?? __('messages.not_found'));
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($currentLocale) ?>" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($resolvedTitle) ?> | <?= htmlspecialchars($siteTitle) ?></title>
    <?= \App\View\Theme\StyleLoader::getInstance()->renderStyles() ?>
    <?= \App\View\Theme\StyleLoader::getInstance()->renderScripts(false) ?>
</head>
<body class="site-shell flex items-center justify-center min-h-screen p-4">
    <div class="card max-w-lg w-full p-8 text-center">
        <div class="w-16 h-16 rounded-2xl bg-danger/15 text-danger flex items-center justify-center text-3xl mx-auto mb-4">
            <i class="fa-solid fa-triangle-exclamation"></i>
        </div>
        <div class="text-xs font-bold uppercase tracking-widest text-primary mb-1"><?= htmlspecialchars($siteTitle) ?></div>
        <div class="text-5xl font-black text-white mb-2">404</div>
        <h1 class="text-xl font-bold text-white mb-3"><?= htmlspecialchars($resolvedTitle) ?></h1>
        <p class="text-xs text-muted leading-relaxed mb-6"><?= nl2br(htmlspecialchars($resolvedContent)) ?></p>
        <div class="flex items-center justify-center gap-3">
            <a href="<?= htmlspecialchars(function_exists('route') ? route('forum.index') : url('/')) ?>" class="btn btn--primary">
                <i class="fa-solid fa-house mr-1"></i><?= htmlspecialchars(__('components.navbar.home')) ?>
            </a>
            <a href="<?= htmlspecialchars(url('/categories')) ?>" class="btn btn--outline">
                <i class="fa-solid fa-folder-open mr-1"></i><?= htmlspecialchars(__('components.navbar.categories')) ?>
            </a>
        </div>
    </div>
</body>
</html>
