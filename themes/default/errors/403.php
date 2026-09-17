<?php

declare(strict_types=1);

$currentLocale = (string)($_GET['lang'] ?? ($_SESSION['locale'] ?? 'tr'));
$siteTitle = strtoupper((string)(defined('APP_NAME') ? APP_NAME : 'Manux'));
$resolvedTitle = (string)($pageTitle ?? __('errors.forbidden'));
$resolvedContent = (string)($pageContent ?? __('auth.forbidden'));
$inLayout = !empty($_has_layout);
\App\View\Theme\StyleLoader::getInstance()->enqueue('error_page_css')->enqueue('error_page_js');
?>
<?php if (!$inLayout): ?>
<!DOCTYPE html>
<html lang="<?= sanitize($currentLocale) ?>" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= sanitize($resolvedTitle) ?> | <?= sanitize($siteTitle) ?></title>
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
                    <strong><?= sanitize($siteTitle) ?></strong>
                    <span><?= sanitize(__('admin.error_page.handler_tag')) ?></span>
                </div>
            </div>
            <span class="error-status-badge error-status-badge--danger">
                <span class="w-2 h-2 rounded-full bg-danger animate-pulse"></span>
                <i class="fa-solid fa-lock text-xs"></i>
                <span><?= sanitize(__('admin.error_page.status_server', ['status' => '403'])) ?></span>
            </span>
        </header>

        <div class="error-summary-section error-entrance error-entrance-delay-2">
            <div class="error-title-row">
                <h1 class="error-title">
                    <i class="fa-solid fa-ban text-danger"></i>
                    <span><?= sanitize($resolvedTitle) ?></span>
                </h1>
                <span class="error-code-tag">
                    <i class="fa-solid fa-code text-[10px] text-primary mr-1"></i>403
                </span>
            </div>

            <div class="error-summary-box">
                <div class="error-summary-box__content">
                    <?= nl2br(sanitize($resolvedContent)) ?>
                </div>
            </div>
        </div>

        <div class="error-actions-grid error-entrance error-entrance-delay-3">
            <a href="<?= sanitize(route('forum.index')) ?>" class="btn btn--primary">
                <i class="fa-solid fa-house mr-1"></i>
                <span><?= sanitize(__('components.navbar.home')) ?></span>
            </a>
            <a href="<?= sanitize(route('categories.index')) ?>" class="btn btn--outline">
                <i class="fa-solid fa-folder-open text-primary mr-1"></i>
                <span><?= sanitize(__('components.navbar.categories')) ?></span>
            </a>
            <button type="button" data-error-action="back" class="btn btn--outline">
                <i class="fa-solid fa-arrow-left text-primary mr-1"></i>
                <span><?= sanitize(__('admin.error_page.previous_page')) ?></span>
            </button>
        </div>
    </section>
</div>

<?php if (!$inLayout): ?>
<?= \App\View\Theme\StyleLoader::getInstance()->renderScripts(true) ?>
</body>
</html>
<?php endif; ?>
