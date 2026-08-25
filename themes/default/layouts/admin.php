<?php
$settingsMgr = new \App\Settings\SettingsSchemaManager();
$siteName = (string)$settingsMgr->getSetting('site_name', 'Enterprise Forum');
$siteDesc = (string)$settingsMgr->getSetting('site_description', 'Enterprise Forum Platform');
$siteKeywords = (string)$settingsMgr->getSetting('site_keywords', 'forum, php, enterprise');
$siteAuthor = (string)$settingsMgr->getSetting('site_author', 'Forum Admin');

$themeManager = new \App\View\ThemeManager();
$headPartial = $themeManager->resolveTemplate('admin/partials/head');
$sidebarPartial = $themeManager->resolveTemplate('admin/partials/sidebar');
$headerPartial = $themeManager->resolveTemplate('admin/partials/header');
$footerPartial = $themeManager->resolveTemplate('admin/partials/footer');
$customizerPartial = $themeManager->resolveTemplate('admin/partials/theme-customizer');
$scriptsPartial = $themeManager->resolveTemplate('admin/partials/scripts');
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($locale ?? 'en') ?>" class="dark">
<head>
    <?php if (file_exists($headPartial)) include $headPartial; ?>
</head>
<body class="bg-dark-bg text-dark-text font-outfit antialiased">
    <!-- Mobile Sidebar Dark Overlay -->
    <div id="sidebar-overlay" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-40 hidden md:hidden"></div>

    <div class="flex min-h-screen bg-dark-bg relative">
        <!-- Sidebar Modular Component -->
        <?php if (file_exists($sidebarPartial)) include $sidebarPartial; ?>

        <!-- Main Content Area -->
        <div class="flex-1 flex flex-col min-w-0 min-h-screen">
            <!-- Header Modular Component -->
            <?php if (file_exists($headerPartial)) include $headerPartial; ?>

            <!-- Content Area -->
            <main class="flex-1 p-6 bg-dark-bg">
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
