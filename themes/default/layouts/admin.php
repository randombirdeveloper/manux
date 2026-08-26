<?php
$settingsMgr = new \App\Settings\SettingsSchemaManager();
$siteName = (string)$settingsMgr->getSetting('site_name', __('admin.common.default_site_name'));
$siteDesc = (string)$settingsMgr->getSetting('site_description', '');
$siteKeywords = (string)$settingsMgr->getSetting('site_keywords', '');
$siteAuthor = (string)$settingsMgr->getSetting('site_author', '');

$themeManager = new \App\View\ThemeManager();
$headPartial = $themeManager->resolveTemplate('admin/partials/head');
$sidebarPartial = $themeManager->resolveTemplate('admin/partials/sidebar');
$headerPartial = $themeManager->resolveTemplate('admin/partials/header');
$mybbHeaderPartial = $themeManager->resolveTemplate('admin/partials/mybb-header');
$footerPartial = $themeManager->resolveTemplate('admin/partials/footer');
$customizerPartial = $themeManager->resolveTemplate('admin/partials/theme-customizer');
$scriptsPartial = $themeManager->resolveTemplate('admin/partials/scripts');
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($_SESSION['locale'] ?? $locale ?? 'tr') ?>" class="dark">
<head>
    <?php if (file_exists($headPartial)) include $headPartial; ?>
</head>
<body class="bg-dark-bg text-dark-text font-outfit antialiased">
    <!-- Mobile Sidebar Dark Overlay -->
    <div id="sidebar-overlay" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-40 hidden md:hidden"></div>

    <!-- MyBB Header Nav Component (Visible when admin_nav_mode is 'header') -->
    <div id="mybb-nav-wrapper" class="hidden">
        <?php if (file_exists($mybbHeaderPartial)) include $mybbHeaderPartial; ?>
    </div>

    <div id="admin-layout-container" class="flex min-h-screen bg-dark-bg relative">
        <!-- Sidebar Modular Component (Visible when admin_nav_mode is 'sidebar') -->
        <div id="sidebar-nav-wrapper" class="contents">
            <?php if (file_exists($sidebarPartial)) include $sidebarPartial; ?>
        </div>

        <!-- Main Content Area -->
        <div class="flex-1 flex flex-col min-w-0 min-h-screen">
            <!-- Header Modular Component (Visible when admin_nav_mode is 'sidebar') -->
            <div id="sidebar-header-wrapper">
                <?php if (file_exists($headerPartial)) include $headerPartial; ?>
            </div>

            <!-- Content Area -->
            <main class="flex-1 p-6 bg-dark-bg">
                <!-- Global SweetAlert Flash Notifications -->
                <?php if (!empty($_SESSION['flash_success']) || !empty($_SESSION['success'])): ?>
                    <?php $swalSuccess = $_SESSION['flash_success'] ?? $_SESSION['success']; unset($_SESSION['flash_success'], $_SESSION['success']); ?>
                    <div data-swal-type="success" data-swal-toast="true" data-swal-title="<?= htmlspecialchars(__('admin.common.success') ?? 'Başarılı') ?>" data-swal-text="<?= htmlspecialchars($swalSuccess) ?>" class="hidden"></div>
                <?php endif; ?>
                <?php if (!empty($_SESSION['flash_error']) || !empty($_SESSION['error'])): ?>
                    <?php $swalError = $_SESSION['flash_error'] ?? $_SESSION['error']; unset($_SESSION['flash_error'], $_SESSION['error']); ?>
                    <div data-swal-type="error" data-swal-title="<?= htmlspecialchars(__('messages.error') ?? 'Hata') ?>" data-swal-text="<?= htmlspecialchars($swalError) ?>" class="hidden"></div>
                <?php endif; ?>
                <?= \App\Navigation\Breadcrumb::render($activeRoute ?? '') ?>
                <?= $content ?>
            </main>

            <!-- Footer Modular Component -->
            <?php if (file_exists($footerPartial)) include $footerPartial; ?>
        </div>
    </div>

    <!-- Theme Customizer Partial -->
    <?php if (file_exists($customizerPartial)) include $customizerPartial; ?>

    <!-- Scripts Modular Component -->
    <?php if (file_exists($scriptsPartial)) include $scriptsPartial; ?>
</body>
</html>
