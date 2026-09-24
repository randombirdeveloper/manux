<?php

declare(strict_types=1);

use App\Application\Admin\Theme\AdminLoginAppearanceService;
use App\Core\FileLoader;
use App\View\TemplateEngine;
use App\View\Theme\StyleLoader;

$themeManager = $themeManager ?? ($this instanceof TemplateEngine ? $this->getThemeManager() : throw new \RuntimeException('ThemeManager not provided to template'));
$headPartial = $themeManager->resolveTemplate('admin/partials/head');
$posterWallPartial = $themeManager->resolveTemplate('admin/partials/admin_login_poster_wall');
$appearanceMenuPartial = $themeManager->resolveTemplate('admin/partials/admin_login_appearance_menu');

$siteName = (string)($siteName ?? (function_exists('config') ? config('app.name', 'Manux') : __('admin.common.default_site_name')));
$logoSrc = (string)(function_exists('config') ? config('app.logo', '') : '');
$adminDashboardUrl = (string)($redirectUrl ?? '');
if ($adminDashboardUrl === '') {
    $adminDashboardUrl = function_exists('route') ? (string)route('admin.dashboard') : (function_exists('admin_url') ? (string)admin_url() : '/admin');
}
if ($adminDashboardUrl === '') {
    $adminDashboardUrl = '/admin';
}

$appearanceService = new AdminLoginAppearanceService();
$loginPresentation = $appearanceService->getPresentationData();
$loginConfig = $loginPresentation['config'];
$effectiveBgType = $loginPresentation['effective_bg_type'];
$posterTracks = $loginPresentation['poster_tracks'];
$sakuraEnabled = $loginPresentation['sakura_enabled'];
$styleScope = 'admin_login';

$safeAccentClass = 'accent-' . sanitize($loginConfig->themeAccent);
$opacityDecimal = number_format($loginConfig->overlayOpacity / 100, 2, '.', '');
$cardSurfaceClass = $loginConfig->cardSurface === 'opaque' ? 'admin-login-card--opaque' : 'admin-login-card--glass';
$cardCornerClass = $loginConfig->cardCorners === 'soft' ? 'admin-login-card--soft' : 'admin-login-card--rounded';
$currentLocale = (string)($_GET['lang'] ?? ($_SESSION['locale'] ?? 'tr'));
?>
<!DOCTYPE html>
<html lang="<?= sanitize($currentLocale) ?>" class="mode-<?= sanitize($loginConfig->themeMode) ?> <?= $loginConfig->themeMode === 'light' ? 'light' : 'dark' ?> <?= $safeAccentClass ?> admin-ui" data-theme="<?= sanitize($loginConfig->themeMode) ?>" data-theme-accent="<?= sanitize($loginConfig->themeAccent) ?>" data-card-width="<?= (int)$loginConfig->cardWidth ?>" data-overlay-opacity="<?= $opacityDecimal ?>" data-anim-speed="<?= sanitize($loginConfig->animationSpeed) ?>">
<head>
    <?php FileLoader::include($headPartial, array_merge(get_defined_vars(), ['styleScope' => 'admin_login'])); ?>
    <meta http-equiv="refresh" content="5;url=<?= sanitize($adminDashboardUrl) ?>">
    <title><?= sanitize($pageTitle ?? __('admin.login.already_logged_in_title')) ?></title>
</head>
<body class="admin-login-body maintenance-body mode-<?= sanitize($loginConfig->themeMode) ?> <?= $loginConfig->themeMode === 'light' ? 'light' : 'dark' ?>"
      data-admin-bg="<?= sanitize($effectiveBgType) ?>"
      data-admin-speed="<?= sanitize($loginConfig->animationSpeed) ?>"
      data-countdown-url="<?= sanitize($adminDashboardUrl) ?>"
      data-countdown-template="<?= sanitize(__('admin.login.redirecting_in')) ?>"
      data-countdown-seconds="5">

    <?php FileLoader::include($posterWallPartial, get_defined_vars()); ?>

    <div class="site-wrapper admin-login-site-wrapper">
        <?php FileLoader::include($appearanceMenuPartial, get_defined_vars()); ?>

        <main id="main-content" class="admin-login-main-content" role="main">
            <section class="hero-section admin-login-hero">
                <div class="hero-logo-box">
                    <?php if (!empty($logoSrc)): ?>
                        <img src="<?= sanitize($logoSrc) ?>" alt="<?= sanitize($siteName) ?>" class="hero-brand-logo-img" width="48" height="48" loading="eager" decoding="async">
                    <?php else: ?>
                        <div class="hero-brand-badge">
                            <div class="hero-flame-icon-wrap" aria-hidden="true"><i class="fa-solid fa-fire-flame-curved hero-flame-icon"></i></div>
                            <span class="hero-brand-name"><?= sanitize($siteName) ?><span class="hero-brand-dot">.</span></span>
                        </div>
                    <?php endif; ?>
                </div>
                <h1 class="hero-title"><?= sanitize(__('admin.common.admin_panel')) ?></h1>
                <p class="hero-subtitle"><?= sanitize(__('admin.login.subtitle')) ?></p>
            </section>

            <section class="letter-card glow-card admin-login-card <?= $cardSurfaceClass ?> <?= $cardCornerClass ?>">
                <div class="border-beam" aria-hidden="true"></div>
                <div class="border-beam-glow" aria-hidden="true"></div>

                <div class="letter-card-header">
                    <div class="letter-badge">
                        <span><?= sanitize($userName ?? __('admin.common.admin_user')) ?></span>
                    </div>
                    <div class="letter-date-chip">
                        <i class="fa-regular fa-clock" aria-hidden="true"></i>
                        <span id="admin-login-server-clock"><?= date('H:i:s') . ' UTC' ?></span>
                    </div>
                </div>

                <div class="admin-login-status-group">
                    <h2 class="admin-login-status-title">
                        <?= sanitize(__('admin.login.already_logged_in_title')) ?>
                    </h2>
                    <p class="admin-login-status-desc">
                        <?= sanitize(__('admin.login.already_logged_in_desc')) ?>
                    </p>
                </div>

                <div class="system-pulse-box">
                    <i class="fa-solid fa-spinner fa-spin system-pulse-icon" aria-hidden="true"></i>
                    <span id="countdown-text" class="system-pulse-text"><?= sanitize(str_replace(':seconds', '5', __('admin.login.redirecting_in'))) ?></span>
                </div>

                <div class="admin-login-actions">
                    <a href="<?= sanitize($adminDashboardUrl) ?>" class="btn-m-action btn-m-primary admin-login-btn-full">
                        <span><?= sanitize(__('admin.login.redirect_now')) ?></span>
                        <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                    </a>
                </div>
            </section>
        </main>

        <footer class="site-footer admin-login-footer">
            <p class="footer-copy">&copy; <?= date('Y') ?> <?= sanitize($siteName) ?> &mdash; <?= sanitize(__('admin.login.footer')) ?></p>
        </footer>
    </div>

    <?php StyleLoader::getInstance()->enqueue('admin_login_js'); ?>
    <?= StyleLoader::getInstance()->renderScripts(true) ?>
</body>
</html>
