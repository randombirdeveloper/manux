<?php

declare(strict_types=1);

$currentLocale = (string)($_GET['lang'] ?? ($_SESSION['locale'] ?? 'tr'));
$siteTitle = (string)(function_exists('config') ? config('app.name', 'Manux Forum') : (defined('APP_NAME') ? APP_NAME : 'Manux Forum'));
$pageTitle = isset($title) && $title !== '' ? (string)$title : (string)__('auth.login_title');

$themeResService = function_exists('app') && app()->has(\App\Services\ThemeResolutionService::class)
    ? app(\App\Services\ThemeResolutionService::class)
    : new \App\Services\ThemeResolutionService();
$tenantIdStr = (string)($_SESSION['tenant_id'] ?? 'default');
$currentUserId = (int)($_SESSION['user_id'] ?? ($_SESSION['user']['id'] ?? ($_SESSION['auth_user_id'] ?? 0)));
$resolvedThemeDefaults = $themeResService->resolveThemeDefaults($tenantIdStr, $currentUserId > 0 ? $currentUserId : null);
$themeMode = (string)($_COOKIE['theme_mode'] ?? ($_SESSION['theme_mode'] ?? ($resolvedThemeDefaults['mode'] ?? 'dark')));
$themeAccent = (string)($_COOKIE['theme_accent'] ?? ($_SESSION['theme_accent'] ?? ($resolvedThemeDefaults['accent'] ?? 'crimson')));
$isCustomAccentHex = (bool)preg_match('/^#[0-9a-fA-F]{6}$/', $themeAccent);
$accentClass = $isCustomAccentHex ? 'accent-custom' : 'accent-' . sanitize($themeAccent);

$csrfToken = class_exists(\App\Http\Middlewares\CsrfMiddleware::class)
    ? \App\Http\Middlewares\CsrfMiddleware::getToken()
    : '';

$swalSuccess = $flash?->get('success') ?? ($_SESSION['flash_success'] ?? null);
$swalError = $flash?->get('error') ?? ($_SESSION['flash_error'] ?? null);
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

$languagesList = function_exists('supported_languages')
    ? supported_languages($currentLocale, $activeRoute ?? null, $routeParams ?? [])
    : [];
?>
<!DOCTYPE html>
<html lang="<?= sanitize($currentLocale) ?>" data-theme="<?= sanitize($themeMode) ?>" data-theme-accent="<?= sanitize($themeAccent) ?>" class="<?= sanitize($themeMode) ?> <?= $themeMode === 'light' ? 'light' : 'dark' ?> <?= $accentClass ?>" hidden>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= sanitize($csrfToken) ?>">
    <title><?= sanitize($pageTitle . ' - ' . $siteTitle) ?></title>

    <?php \App\View\Theme\StyleLoader::getInstance()->loadDefaults('auth'); ?>
    <?= \App\View\Theme\StyleLoader::getInstance()->renderStyles() ?>
    <?= \App\View\Theme\StyleLoader::getInstance()->renderScripts(false) ?>
    <?= \App\View\Theme\StyleLoader::getInstance()->renderNavigationManifest() ?>

    <meta data-swal-config
          data-swal-ok="<?= sanitize((string)__('admin.common.ok')) ?>"
          data-swal-cancel="<?= sanitize((string)__('admin.common.cancel')) ?>"
          data-swal-confirm-yes="<?= sanitize((string)__('admin.common.confirm_yes')) ?>"
          data-swal-confirm-no="<?= sanitize((string)__('admin.common.confirm_no')) ?>"
          data-swal-success="<?= sanitize((string)__('admin.common.success')) ?>"
          data-swal-error="<?= sanitize((string)__('admin.common.error')) ?>"
          data-swal-warning="<?= sanitize((string)__('admin.common.warning')) ?>"
          data-swal-info="<?= sanitize((string)__('admin.common.info')) ?>">
</head>
<body class="auth-layout" hx-boost="true">
    <div class="auth-bg" aria-hidden="true">
        <div class="auth-bg__mesh"></div>
        <div class="auth-bg__grid"></div>
    </div>

    <header class="auth-topbar">
        <a href="<?= sanitize(route('forum.index')) ?>" class="auth-topbar__link">
            <i class="fa-solid fa-arrow-left auth-topbar__icon" aria-hidden="true"></i>
            <span><?= sanitize((string)__('auth.back_to_forum')) ?></span>
        </a>

        <div class="auth-topbar__actions">
            <?php if (!empty($languagesList)): ?>
                <div class="auth-lang-switcher" role="group" aria-label="<?= sanitize((string)__('theme.footer.language')) ?>">
                    <span class="auth-lang-switcher__icon" aria-hidden="true"><i class="fa-solid fa-globe"></i></span>
                    <div class="auth-lang-switcher__list">
                        <?php foreach ($languagesList as $lang): ?>
                            <?php
                            $isActive = !empty($lang['is_active']);
                            $langCode = (string)($lang['code'] ?? 'tr');
                            $langLabel = strtoupper($langCode);
                            $langUrl = (string)($lang['url'] ?? '?lang=' . $langCode);
                            ?>
                            <a href="<?= sanitize($langUrl) ?>"
                               class="auth-lang-btn <?= $isActive ? 'auth-lang-btn--active' : '' ?>"
                               hx-boost="false"
                               data-full-navigation="true"
                               <?= $isActive ? 'aria-current="true"' : '' ?>
                               title="<?= sanitize((string)($lang['name'] ?? $langLabel)) ?>">
                                <?= sanitize($langLabel) ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <button type="button" class="auth-theme-toggle" data-theme-toggle aria-label="<?= sanitize((string)__('theme.header.toggle_theme')) ?>" title="<?= sanitize((string)__('theme.header.toggle_theme')) ?>">
                <i class="fa-solid fa-sun <?= $themeMode === 'dark' ? 'hidden' : '' ?>" data-icon-sun aria-hidden="true"></i>
                <i class="fa-solid fa-moon <?= $themeMode === 'dark' ? '' : 'hidden' ?>" data-icon-moon aria-hidden="true"></i>
            </button>
        </div>
    </header>

    <main class="auth-container" id="main-content">
        <div class="auth-brand">
            <a href="<?= sanitize(route('forum.index')) ?>" class="auth-brand__link">
                <span class="auth-brand__mark" aria-hidden="true">
                    <i class="fa-solid fa-comments"></i>
                </span>
                <span class="auth-brand__text">
                    <?= sanitize($siteTitle) ?><span class="auth-brand__dot">.</span>
                </span>
            </a>
        </div>

        <?php if (!empty($swalSuccess)): ?>
            <div data-swal-type="success" data-swal-toast="true" data-swal-title="<?= sanitize((string)__('admin.common.success')) ?>" data-swal-text="<?= sanitize((string)$swalSuccess) ?>" class="hidden"></div>
        <?php endif; ?>

        <?php if (!empty($swalError)): ?>
            <div data-swal-type="error" data-swal-title="<?= sanitize((string)__('admin.common.error')) ?>" data-swal-text="<?= sanitize((string)$swalError) ?>" class="hidden"></div>
        <?php endif; ?>

        <?php load_content(); ?>
    </main>

    <?= \App\View\Theme\StyleLoader::getInstance()->renderScripts(true) ?>
</body>
</html>
