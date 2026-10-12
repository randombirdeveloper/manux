<?php

declare(strict_types=1);

$siteName = (string)($siteName ?? __('admin.common.default_site_name'));
$siteDesc = (string)($siteDesc ?? '');
$siteKeywords = (string)($siteKeywords ?? '');
$siteAuthor = (string)($siteAuthor ?? '');

$themeManager = $themeManager ?? new \App\View\ThemeManager();
$headPartial = $themeManager->resolveTemplate('admin/partials/head');
$sidebarPartial = $themeManager->resolveTemplate('admin/partials/sidebar');
$headerPartial = $themeManager->resolveTemplate('admin/partials/header');
$mybbHeaderPartial = $themeManager->resolveTemplate('admin/partials/mybb-header');
$footerPartial = $themeManager->resolveTemplate('admin/partials/footer');
$customizerPartial = $themeManager->resolveTemplate('admin/partials/theme-customizer');
$scriptsPartial = $themeManager->resolveTemplate('admin/partials/scripts');

$settingsManager = new \App\Settings\SettingsSchemaManager();
$defaultMode = (string)($settingsManager->getSetting('theme_mode', 'dark'));
$defaultAccent = (string)($settingsManager->getSetting('theme_accent', 'crimson'));
$spaAdminEnabled = (bool)($settingsManager->getSetting('spa_navigation_admin_enabled', true));
$safeAccentClass = in_array($defaultAccent, ['crimson', 'emerald', 'indigo', 'amber', 'cyan'], true) ? 'accent-' . $defaultAccent : '';
$activeRouteName = (string)($activeRoute ?? '');
?>
<!DOCTYPE html>
<html lang="<?= sanitize($_SESSION['locale'] ?? $locale ?? 'tr') ?>" class="<?= $defaultMode === 'light' ? 'light' : 'dark' ?> <?= $safeAccentClass ?> admin-ui" data-theme="<?= sanitize($defaultMode) ?>" data-theme-accent="<?= sanitize($defaultAccent) ?>" data-default-mode="<?= sanitize($defaultMode) ?>" data-default-accent="<?= sanitize($defaultAccent) ?>" hidden>
<head<?php if ($spaAdminEnabled): ?> hx-head="merge"<?php endif; ?>>
    <?php \App\Core\FileLoader::include($headPartial, get_defined_vars()); ?>
</head>
<body class="admin-app"<?php if ($spaAdminEnabled): ?> hx-ext="head-support" data-admin-spa="on" data-admin-spa-enabled="true"<?php endif; ?>>
    <?php if ($spaAdminEnabled): ?>
        <div id="admin-spa-progress-bar" class="admin-spa-progress-bar" aria-hidden="true"></div>
    <?php endif; ?>
    <a href="#main-content" class="skip-link sr-only focus:not-sr-only"><?= sanitize(__('admin.header.skip_to_content')) ?></a>
    <div id="admin-spa-announcer" class="sr-only" role="status" aria-live="polite" aria-atomic="true"></div>
    <div id="sidebar-overlay" class="hidden"></div>
    <div id="mybb-nav-wrapper" class="hidden">
        <?php \App\Core\FileLoader::include($mybbHeaderPartial, get_defined_vars()); ?>
    </div>
    <div id="admin-layout-container" class="admin-shell">
        <div id="sidebar-nav-wrapper" class="contents">
            <?php \App\Core\FileLoader::include($sidebarPartial, get_defined_vars()); ?>
        </div>
        <div class="admin-main-column">
            <div id="sidebar-header-wrapper">
                <?php \App\Core\FileLoader::include($headerPartial, get_defined_vars()); ?>
            </div>
            <main class="admin-main-content" id="main-content" tabindex="-1" data-admin-route="<?= sanitize($activeRouteName) ?>" data-admin-spa-content="true">
                <?php if (!empty($swalSuccess)): ?>
                    <div data-swal-type="success" data-swal-toast="true" data-swal-title="<?= sanitize(__('admin.common.success')) ?>" data-swal-text="<?= sanitize($swalSuccess) ?>" class="hidden"></div>
                <?php endif; ?>
                <?php if (!empty($swalError)): ?>
                    <div data-swal-type="error" data-swal-title="<?= sanitize(__('admin.common.error')) ?>" data-swal-text="<?= sanitize($swalError) ?>" class="hidden"></div>
                <?php endif; ?>
                <?= \App\Navigation\Breadcrumb::render($activeRouteName) ?>
                <?php load_content(); ?>
            </main>
            <?php \App\Core\FileLoader::include($footerPartial, get_defined_vars()); ?>
        </div>
    </div>
    <?php \App\Core\FileLoader::include($customizerPartial, array_merge(get_defined_vars(), ['showNavMode' => true])); ?>
    <?php \App\Core\FileLoader::include($scriptsPartial, get_defined_vars()); ?>
</body>
</html>
