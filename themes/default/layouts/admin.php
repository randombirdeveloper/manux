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

$swalSuccess = $flash?->get('success') ?? null;
$swalError = $flash?->get('error') ?? null;
?>
<!DOCTYPE html>
<html lang="<?= sanitize($_SESSION['locale'] ?? $locale ?? 'tr') ?>" class="dark">
<head>
    <?php \App\Core\FileLoader::include($headPartial, get_defined_vars()); ?>
</head>
<body class="bg-dark-bg text-dark-text font-outfit antialiased">
    <div id="sidebar-overlay" class="hidden"></div>
    <div id="mybb-nav-wrapper" class="hidden">
        <?php \App\Core\FileLoader::include($mybbHeaderPartial, get_defined_vars()); ?>
    </div>
    <div id="admin-layout-container" class="flex min-h-screen bg-dark-bg relative overflow-x-hidden">
        <div id="sidebar-nav-wrapper" class="contents">
            <?php \App\Core\FileLoader::include($sidebarPartial, get_defined_vars()); ?>
        </div>
        <div class="flex-1 flex flex-col min-w-0 min-h-screen">
            <div id="sidebar-header-wrapper">
                <?php \App\Core\FileLoader::include($headerPartial, get_defined_vars()); ?>
            </div>
            <main class="flex-1 p-3.5 sm:p-6 bg-dark-bg min-w-0" id="main-content">
                <?php if (!empty($swalSuccess)): ?>
                    <div data-swal-type="success" data-swal-toast="true" data-swal-title="<?= sanitize(__('admin.common.success')) ?>" data-swal-text="<?= sanitize($swalSuccess) ?>" class="hidden"></div>
                <?php endif; ?>
                <?php if (!empty($swalError)): ?>
                    <div data-swal-type="error" data-swal-title="<?= sanitize(__('admin.common.error')) ?>" data-swal-text="<?= sanitize($swalError) ?>" class="hidden"></div>
                <?php endif; ?>
                <?= \App\Navigation\Breadcrumb::render($activeRoute ?? '') ?>
                <?php load_content(); ?>
            </main>
            <?php \App\Core\FileLoader::include($footerPartial, get_defined_vars()); ?>
        </div>
    </div>
    <?php \App\Core\FileLoader::include($customizerPartial, array_merge(get_defined_vars(), ['showNavMode' => true])); ?>
    <?php \App\Core\FileLoader::include($scriptsPartial, get_defined_vars()); ?>
</body>
</html>
