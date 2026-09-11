<?php

declare(strict_types=1);

$currentLocale = (string)($_GET['lang'] ?? ($_SESSION['locale'] ?? 'tr'));
$siteTitle = strtoupper((string)(defined('APP_NAME') ? APP_NAME : 'Manux'));
$resolvedTitle = (string)($pageTitle ?? __('errors.forbidden'));
$resolvedContent = (string)($pageContent ?? __('auth.forbidden'));
$inLayout = !empty($_has_layout);
?>
<?php if (!$inLayout): ?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($currentLocale) ?>" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($resolvedTitle) ?> | <?= htmlspecialchars($siteTitle) ?></title>
    <?= \App\View\Theme\StyleLoader::getInstance()->renderStyles() ?>
    <?= \App\View\Theme\StyleLoader::getInstance()->renderScripts(false) ?>
</head>
<body class="site-shell">
<?php endif; ?>

<div class="site-container error-page-wrapper">
    <section class="error-card-container">
        <span class="error-hero-watermark" aria-hidden="true">403</span>

        <header class="error-card-header error-entrance error-entrance-delay-1">
            <div class="error-card-brand">
                <div class="error-card-brand-icon error-icon-pulse">
                    <i class="fa-solid fa-shield-halved"></i>
                </div>
                <div class="error-card-brand-text">
                    <strong><?= htmlspecialchars($siteTitle) ?></strong>
                    <span><?= htmlspecialchars(__('admin.error_page.handler_tag')) ?></span>
                </div>
            </div>
            <span class="error-status-badge error-status-badge--danger">
                <span class="w-2 h-2 rounded-full bg-danger animate-pulse"></span>
                <i class="fa-solid fa-lock text-xs"></i>
                <span><?= htmlspecialchars(__('admin.error_page.status_server', ['status' => '403'])) ?></span>
            </span>
        </header>

        <div class="error-summary-section error-entrance error-entrance-delay-2">
            <div class="error-title-row">
                <h1 class="error-title">
                    <i class="fa-solid fa-ban text-danger"></i>
                    <span><?= htmlspecialchars($resolvedTitle) ?></span>
                </h1>
                <span class="error-code-tag">
                    <i class="fa-solid fa-code text-[10px] text-primary mr-1"></i>403
                </span>
            </div>

            <div class="error-summary-box">
                <div class="error-summary-box__content">
                    <?= nl2br(htmlspecialchars($resolvedContent)) ?>
                </div>
            </div>
        </div>

        <div class="error-actions-grid error-entrance error-entrance-delay-3">
            <a href="<?= htmlspecialchars(function_exists('route') ? route('forum.index') : url('/')) ?>" class="btn btn--primary">
                <i class="fa-solid fa-house mr-1"></i>
                <span><?= htmlspecialchars(__('components.navbar.home')) ?></span>
            </a>
            <a href="<?= htmlspecialchars(function_exists('route') ? route('categories.index') : url('/categories')) ?>" class="btn btn--outline">
                <i class="fa-solid fa-folder-open text-primary mr-1"></i>
                <span><?= htmlspecialchars(__('components.navbar.categories')) ?></span>
            </a>
            <a href="javascript:history.back()" class="btn btn--outline">
                <i class="fa-solid fa-arrow-left text-primary mr-1"></i>
                <span><?= htmlspecialchars(__('admin.error_page.previous_page')) ?></span>
            </a>
        </div>
    </section>
</div>

<?php if (!$inLayout): ?>
</body>
</html>
<?php endif; ?>
