<?php

declare(strict_types=1);

$currentLocale = (string)($_GET['lang'] ?? ($_SESSION['locale'] ?? 'tr'));
$pageTitle = (string)($title ?? (defined('APP_NAME') ? APP_NAME : 'Manux Forum'));
$siteTitle = (string)(defined('APP_NAME') ? APP_NAME : 'Manux Forum');
$themeMode = (string)($_SESSION['theme_mode'] ?? 'dark');
$currentUserId = (int)($_SESSION['user_id'] ?? ($_SESSION['user']['id'] ?? ($_SESSION['auth_user_id'] ?? 0)));
$csrfToken = class_exists(\App\Http\Middlewares\CsrfMiddleware::class)
    ? \App\Http\Middlewares\CsrfMiddleware::getToken()
    : '';
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($currentLocale, ENT_QUOTES, 'UTF-8') ?>" data-theme="<?= htmlspecialchars($themeMode, ENT_QUOTES, 'UTF-8') ?>" class="<?= $themeMode === 'light' ? 'light' : 'dark' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
    <meta name="user-id" content="<?= htmlspecialchars((string)$currentUserId, ENT_QUOTES, 'UTF-8') ?>">
    <?php
    $tenantId = (int)($_SESSION['tenant_id'] ?? 0);
    if ($tenantId > 0): ?>
    <meta name="tenant-id" content="<?= $tenantId ?>">
    <?php endif; ?>
    <meta data-swal-config
          data-swal-ok="<?= htmlspecialchars(__('admin.common.ok')) ?>"
          data-swal-cancel="<?= htmlspecialchars(__('admin.common.cancel')) ?>"
          data-swal-confirm-yes="<?= htmlspecialchars(__('admin.common.confirm_yes')) ?>"
          data-swal-confirm-no="<?= htmlspecialchars(__('admin.common.confirm_no')) ?>"
          data-swal-success="<?= htmlspecialchars(__('admin.common.success')) ?>"
          data-swal-error="<?= htmlspecialchars(__('admin.common.error')) ?>"
          data-swal-warning="<?= htmlspecialchars(__('admin.common.warning')) ?>"
          data-swal-info="<?= htmlspecialchars(__('admin.common.info')) ?>"
          data-swal-unauthorized="<?= htmlspecialchars(__('auth.unauthorized')) ?>"
          data-swal-forbidden="<?= htmlspecialchars(__('auth.forbidden')) ?>"
          data-swal-rate-limit="<?= htmlspecialchars(__('auth.rate_limit_exceeded')) ?>">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?> - <?= htmlspecialchars($siteTitle, ENT_QUOTES, 'UTF-8') ?></title>
    
    <?= \App\View\Theme\ThemeHookEngine::getInstance()->renderHook('site_head_meta') ?>
    <?= \App\View\Theme\ThemeHookEngine::getInstance()->renderHook('thread_head_seo', isset($thread) ? [$thread] : []) ?>
    <?= \App\View\Theme\ThemeHookEngine::getInstance()->renderHook('category_head_seo', isset($category) ? [$category] : []) ?>
    
    <?php \App\View\Theme\StyleLoader::getInstance()->loadDefaults('forum')->enqueue('outfit')->enqueue('inter'); ?>
    <?= \App\View\Theme\StyleLoader::getInstance()->renderStyles() ?>
    
    <?= \App\View\Theme\StyleLoader::getInstance()->renderScripts(false) ?>
    <script src="<?= htmlspecialchars(asset('js/theme-customizer.js'), ENT_QUOTES, 'UTF-8') ?>"></script>
</head>
<body class="site-shell" hx-boost="true" hx-indicator="#spa-progress-bar">
    <div id="spa-progress-bar" class="spa-progress-bar" aria-hidden="true"></div>
