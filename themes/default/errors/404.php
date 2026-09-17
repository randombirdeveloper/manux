<?php

declare(strict_types=1);

$currentLocale = (string)($_GET['lang'] ?? ($_SESSION['locale'] ?? 'tr'));
$siteTitle = (string)(defined('APP_NAME') ? APP_NAME : 'Forum');
$resolvedTitle = (string)($pageTitle ?? __('messages.not_found_404'));
$resolvedContent = (string)($pageContent ?? ($message ?? __('messages.not_found')));
$homeUrl = route('forum.index');
$categoriesUrl = route('categories.index');
?>
<!DOCTYPE html>
<html lang="<?= sanitize($currentLocale) ?>" class="dark" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= sanitize($resolvedTitle . ' | ' . $siteTitle) ?></title>
    <?= \App\View\Theme\StyleLoader::getInstance()->renderStyles() ?>
    <?= \App\View\Theme\StyleLoader::getInstance()->renderScripts(false) ?>
</head>
<body class="site-shell">
    <div class="site-container">
        <div class="error-card">
            <div class="error-card-brand">
                <div class="error-card-brand-icon">
                    <i class="fa-solid fa-fire"></i>
                </div>
                <div class="error-card-brand-text">
                    <strong><?= sanitize(strtoupper(defined('APP_NAME') ? APP_NAME : 'MANUX')) ?></strong>
                    <span><?= sanitize(__('messages.forum_platform')) ?></span>
                </div>
            </div>
            <div class="error-card__icon">
                <i class="fa-solid fa-magnifying-glass"></i>
            </div>
            <span class="badge badge--primary">404</span>
            <h1 class="error-card__title"><?= sanitize($resolvedTitle) ?></h1>
            <p class="error-card__desc"><?= sanitize($resolvedContent) ?></p>

            <div class="error-card__actions">
                <a href="<?= sanitize($homeUrl) ?>" class="btn btn--primary">
                    <i class="fa-solid fa-house mr-1.5"></i><?= sanitize(__('components.navbar.home')) ?>
                </a>
                <a href="<?= sanitize($categoriesUrl) ?>" class="btn btn--secondary">
                    <i class="fa-solid fa-folder-open mr-1.5"></i><?= sanitize(__('components.navbar.categories')) ?>
                </a>
            </div>
        </div>
    </div>
    <?= \App\View\Theme\StyleLoader::getInstance()->renderScripts(true) ?>
</body>
</html>
