<?php

declare(strict_types=1);

$currentLocale = (string)($_GET['lang'] ?? ($_SESSION['locale'] ?? 'tr'));
$siteTitle = (string)(defined('APP_NAME') ? APP_NAME : 'Manux Forum');
$pageTitle = isset($title) && $title !== '' ? (string)$title : (string)__('auth.login_title');
$themeMode = (string)($_COOKIE['theme_mode'] ?? ($_SESSION['theme_mode'] ?? 'dark'));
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
<html lang="<?= htmlspecialchars($currentLocale, ENT_QUOTES, 'UTF-8') ?>" data-theme="<?= htmlspecialchars($themeMode, ENT_QUOTES, 'UTF-8') ?>" class="<?= $themeMode === 'light' ? 'light' : 'dark' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
    <title><?= htmlspecialchars($pageTitle . ' - ' . $siteTitle, ENT_QUOTES, 'UTF-8') ?></title>
    
    <?php \App\View\Theme\StyleLoader::getInstance()->loadDefaults('auth'); ?>
    <?= \App\View\Theme\StyleLoader::getInstance()->renderStyles() ?>
    <?= \App\View\Theme\StyleLoader::getInstance()->renderScripts(false) ?>

    <meta data-swal-config
          data-swal-ok="<?= htmlspecialchars((string)__('admin.common.ok'), ENT_QUOTES, 'UTF-8') ?>"
          data-swal-cancel="<?= htmlspecialchars((string)__('admin.common.cancel'), ENT_QUOTES, 'UTF-8') ?>"
          data-swal-confirm-yes="<?= htmlspecialchars((string)__('admin.common.confirm_yes'), ENT_QUOTES, 'UTF-8') ?>"
          data-swal-confirm-no="<?= htmlspecialchars((string)__('admin.common.confirm_no'), ENT_QUOTES, 'UTF-8') ?>"
          data-swal-success="<?= htmlspecialchars((string)__('admin.common.success'), ENT_QUOTES, 'UTF-8') ?>"
          data-swal-error="<?= htmlspecialchars((string)__('admin.common.error'), ENT_QUOTES, 'UTF-8') ?>"
          data-swal-warning="<?= htmlspecialchars((string)__('admin.common.warning'), ENT_QUOTES, 'UTF-8') ?>"
          data-swal-info="<?= htmlspecialchars((string)__('admin.common.info'), ENT_QUOTES, 'UTF-8') ?>">
</head>
<body class="auth-layout" hx-boost="false">
    <div class="auth-bg" aria-hidden="true">
        <div class="auth-bg__mesh"></div>
        <div class="auth-bg__grid"></div>
    </div>

    <header class="auth-topbar">
        <a href="<?= htmlspecialchars(route('forum.index'), ENT_QUOTES, 'UTF-8') ?>" class="auth-topbar__link">
            <i class="fa-solid fa-arrow-left auth-topbar__icon" aria-hidden="true"></i>
            <span><?= htmlspecialchars((string)__('auth.back_to_forum'), ENT_QUOTES, 'UTF-8') ?></span>
        </a>

        <div class="auth-topbar__actions">
            <?php if (!empty($languagesList)): ?>
                <div class="auth-lang-switcher" role="group" aria-label="<?= htmlspecialchars((string)__('theme.footer.language'), ENT_QUOTES, 'UTF-8') ?>">
                    <span class="auth-lang-switcher__icon" aria-hidden="true"><i class="fa-solid fa-globe"></i></span>
                    <div class="auth-lang-switcher__list">
                        <?php foreach ($languagesList as $lang): ?>
                            <?php
                            $isActive = !empty($lang['is_active']);
                            $langCode = (string)($lang['code'] ?? 'tr');
                            $langLabel = strtoupper($langCode);
                            $langUrl = (string)($lang['url'] ?? '?lang=' . $langCode);
                            ?>
                            <a href="<?= htmlspecialchars($langUrl, ENT_QUOTES, 'UTF-8') ?>"
                               class="auth-lang-btn <?= $isActive ? 'auth-lang-btn--active' : '' ?>"
                               <?= $isActive ? 'aria-current="true"' : '' ?>
                               title="<?= htmlspecialchars((string)($lang['name'] ?? $langLabel), ENT_QUOTES, 'UTF-8') ?>">
                                <?= htmlspecialchars($langLabel, ENT_QUOTES, 'UTF-8') ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <button type="button" class="auth-theme-toggle" data-theme-toggle aria-label="<?= htmlspecialchars((string)__('theme.header.toggle_theme'), ENT_QUOTES, 'UTF-8') ?>" title="<?= htmlspecialchars((string)__('theme.header.toggle_theme'), ENT_QUOTES, 'UTF-8') ?>">
                <i class="fa-solid fa-sun <?= $themeMode === 'dark' ? 'hidden' : '' ?>" data-icon-sun aria-hidden="true"></i>
                <i class="fa-solid fa-moon <?= $themeMode === 'dark' ? '' : 'hidden' ?>" data-icon-moon aria-hidden="true"></i>
            </button>
        </div>
    </header>

    <main class="auth-container" id="main-content">
        <div class="auth-brand">
            <a href="<?= htmlspecialchars(route('forum.index'), ENT_QUOTES, 'UTF-8') ?>" class="auth-brand__link">
                <span class="auth-brand__mark" aria-hidden="true">
                    <i class="fa-solid fa-comments"></i>
                </span>
                <span class="auth-brand__text">
                    <?= htmlspecialchars($siteTitle, ENT_QUOTES, 'UTF-8') ?><span class="auth-brand__dot">.</span>
                </span>
            </a>
        </div>

        <?php if (!empty($swalSuccess)): ?>
            <div data-swal-type="success" data-swal-toast="true" data-swal-title="<?= htmlspecialchars((string)__('admin.common.success'), ENT_QUOTES, 'UTF-8') ?>" data-swal-text="<?= htmlspecialchars((string)$swalSuccess, ENT_QUOTES, 'UTF-8') ?>" class="hidden"></div>
        <?php endif; ?>

        <?php if (!empty($swalError)): ?>
            <div data-swal-type="error" data-swal-title="<?= htmlspecialchars((string)__('admin.common.error'), ENT_QUOTES, 'UTF-8') ?>" data-swal-text="<?= htmlspecialchars((string)$swalError, ENT_QUOTES, 'UTF-8') ?>" class="hidden"></div>
        <?php endif; ?>

        <?= $content ?? '' ?>
    </main>

    <?= \App\View\Theme\StyleLoader::getInstance()->renderScripts(true) ?>
</body>
</html>
