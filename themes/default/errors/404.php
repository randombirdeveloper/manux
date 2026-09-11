<?php

declare(strict_types=1);

$currentLocale = (string)($_GET['lang'] ?? ($_SESSION['locale'] ?? 'tr'));
$siteTitle = (string)(defined('APP_NAME') ? APP_NAME : 'Forum');
$resolvedTitle = (string)($pageTitle ?? __('messages.not_found_404'));
$resolvedContent = (string)($pageContent ?? ($message ?? __('messages.not_found')));
$homeUrl = function_exists('route') ? route('forum.index') : url('/');
$categoriesUrl = function_exists('route') ? route('categories.index') : (function_exists('url') ? url('/categories') : '/categories');
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($currentLocale) ?>" class="dark" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($resolvedTitle . ' | ' . $siteTitle) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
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
                    <strong><?= htmlspecialchars(strtoupper(defined('APP_NAME') ? APP_NAME : 'MANUX'), ENT_QUOTES, 'UTF-8') ?></strong>
                    <span><?= htmlspecialchars(__('messages.forum_platform')) ?></span>
                </div>
            </div>
            <div class="error-card__icon">
                <i class="fa-solid fa-magnifying-glass"></i>
            </div>
            <span class="badge badge--primary">404</span>
            <h1 class="error-card__title"><?= htmlspecialchars($resolvedTitle) ?></h1>
            <p class="error-card__desc"><?= htmlspecialchars($resolvedContent) ?></p>

            <div class="error-card__actions">
                <a href="<?= htmlspecialchars($homeUrl) ?>" class="btn btn--primary">
                    <i class="fa-solid fa-house mr-1.5"></i><?= htmlspecialchars(__('components.navbar.home')) ?>
                </a>
                <a href="<?= htmlspecialchars($categoriesUrl) ?>" class="btn btn--secondary">
                    <i class="fa-solid fa-folder-open mr-1.5"></i><?= htmlspecialchars(__('components.navbar.categories')) ?>
                </a>
            </div>
        </div>
    </div>
</body>
</html>
