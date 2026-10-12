<?php

declare(strict_types=1);

use App\Application\Admin\Theme\AdminLoginAppearanceService;
use App\Core\FileLoader;
use App\Form\FormBuilder;
use App\View\TemplateEngine;
use App\View\Theme\StyleLoader;

$themeManager = $themeManager ?? ($this instanceof TemplateEngine ? $this->getThemeManager() : throw new \RuntimeException('ThemeManager not provided to template'));
$headPartial = $themeManager->resolveTemplate('admin/partials/head');
$posterWallPartial = $themeManager->resolveTemplate('admin/partials/admin_login_poster_wall');
$appearanceMenuPartial = $themeManager->resolveTemplate('admin/partials/admin_login_appearance_menu');

$siteName = (string)($siteName ?? (function_exists('config') ? config('app.name', 'Manux') : __('admin.common.default_site_name')));
$logoSrc = (string)(function_exists('config') ? config('app.logo', '') : '');

$appearanceService = new AdminLoginAppearanceService();
$loginPresentation = $appearanceService->getPresentationData();
$loginConfig = $loginPresentation['config'];
$effectiveBgType = $loginPresentation['effective_bg_type'];
$posterTracks = $loginPresentation['poster_tracks'];
$sakuraEnabled = $loginPresentation['sakura_enabled'];
$styleScope = 'admin_login';

$forgotForm = FormBuilder::create(route('admin.password.email'), 'POST')
    ->setSubmitLabel(__('admin.login.forgot_password_submit'))
    ->setSubmitClass('btn-m-action btn-m-primary admin-btn admin-btn--primary admin-login__submit')
    ->email('email', [
        'label' => __('admin.login.email'),
        'placeholder' => __('admin.login.email_placeholder'),
        'required' => true,
        'icon' => 'fa-envelope',
        'autocomplete' => 'email',
    ]);

$safeAccentClass = 'accent-' . sanitize($loginConfig->themeAccent);
$opacityDecimal = number_format($loginConfig->overlayOpacity / 100, 2, '.', '');
$cardSurfaceClass = $loginConfig->cardSurface === 'opaque' ? 'admin-login-card--opaque' : 'admin-login-card--glass';
$cardCornerClass = $loginConfig->cardCorners === 'soft' ? 'admin-login-card--soft' : 'admin-login-card--rounded';
$currentLocale = (string)($_GET['lang'] ?? ($_SESSION['locale'] ?? 'tr'));
?>
<!DOCTYPE html>
<html lang="<?= sanitize($currentLocale) ?>" class="mode-<?= sanitize($loginConfig->themeMode) ?> <?= $loginConfig->themeMode === 'light' ? 'light' : 'dark' ?> <?= $safeAccentClass ?> admin-ui" data-theme="<?= sanitize($loginConfig->themeMode) ?>" data-theme-accent="<?= sanitize($loginConfig->themeAccent) ?>" data-card-width="<?= (int)$loginConfig->cardWidth ?>" data-overlay-opacity="<?= $opacityDecimal ?>" data-anim-speed="<?= sanitize($loginConfig->animationSpeed) ?>" hidden>
<head>
    <?php FileLoader::include($headPartial, array_merge(get_defined_vars(), ['styleScope' => 'admin_login'])); ?>
</head>
<body class="admin-login-body maintenance-body mode-<?= sanitize($loginConfig->themeMode) ?> <?= $loginConfig->themeMode === 'light' ? 'light' : 'dark' ?>" data-admin-bg="<?= sanitize($effectiveBgType) ?>" data-admin-speed="<?= sanitize($loginConfig->animationSpeed) ?>">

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
                <p class="hero-subtitle"><?= sanitize(__('admin.login.forgot_password_subtitle')) ?></p>
            </section>

            <section class="letter-card glow-card admin-login-card <?= $cardSurfaceClass ?> <?= $cardCornerClass ?>">
                <div class="border-beam" aria-hidden="true"></div>
                <div class="border-beam-glow" aria-hidden="true"></div>

                <div class="letter-card-header">
                    <div class="letter-badge">
                        <span><?= sanitize(__('admin.login.forgot_password_title')) ?></span>
                    </div>
                    <div class="letter-date-chip">
                        <i class="fa-regular fa-clock mr-1" aria-hidden="true"></i>
                        <span id="admin-login-server-clock"><?= date('H:i:s') . ' UTC' ?></span>
                    </div>
                </div>

                <?php if (!empty($error)): ?>
                    <div data-swal-type="error" data-swal-title="<?= sanitize(__('admin.common.error')) ?>" data-swal-text="<?= sanitize($error) ?>" class="is-hidden"></div>
                <?php endif; ?>

                <?php if (!empty($success)): ?>
                    <div data-swal-type="success" data-swal-title="<?= sanitize(__('admin.common.success')) ?>" data-swal-text="<?= sanitize($success) ?>" class="is-hidden"></div>
                <?php endif; ?>

                <p class="admin-login-desc-text">
                    <?= sanitize(__('admin.login.forgot_password_desc')) ?>
                </p>

                <?= $forgotForm->render() ?>

                <div class="admin-login-forgot-wrap">
                    <a href="<?= sanitize(route('admin.login', [], function_exists('current_locale') ? current_locale() : 'tr')) ?>" class="admin-login-forgot-link">
                        <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                        <span><?= sanitize(__('admin.login.back_to_login')) ?></span>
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
