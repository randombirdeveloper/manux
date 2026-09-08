<?php

declare(strict_types=1);

$siteName = (string)($siteName ?? __('admin.common.default_site_name'));
$siteDesc = (string)($siteDesc ?? '');
$siteKeywords = (string)($siteKeywords ?? '');
$siteAuthor = (string)($siteAuthor ?? '');

$themeManager = $themeManager ?? ($this instanceof \App\View\TemplateEngine ? $this->getThemeManager() : throw new \RuntimeException('ThemeManager not provided to layout'));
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
<html lang="<?= htmlspecialchars($_SESSION['locale'] ?? $locale ?? 'tr') ?>" class="dark">
<head>
    <?php if (file_exists($headPartial)) include $headPartial; ?>
</head>
<body class="bg-dark-bg text-dark-text font-outfit antialiased">
    <div id="sidebar-overlay" class="hidden"></div>
    <div id="mybb-nav-wrapper" class="hidden">
        <?php if (file_exists($mybbHeaderPartial)) include $mybbHeaderPartial; ?>
    </div>
    <div id="admin-layout-container" class="flex min-h-screen bg-dark-bg relative overflow-x-hidden">
        <div id="sidebar-nav-wrapper" class="contents">
            <?php if (file_exists($sidebarPartial)) include $sidebarPartial; ?>
        </div>
        <div class="flex-1 flex flex-col min-w-0 min-h-screen">
            <div id="sidebar-header-wrapper">
                <?php if (file_exists($headerPartial)) include $headerPartial; ?>
            </div>
            <main class="flex-1 p-3.5 sm:p-6 bg-dark-bg min-w-0" id="main-content">
                <?php if (!empty($swalSuccess)): ?>
                    <div data-swal-type="success" data-swal-toast="true" data-swal-title="<?= htmlspecialchars(__('admin.common.success')) ?>" data-swal-text="<?= htmlspecialchars($swalSuccess) ?>" class="hidden"></div>
                <?php endif; ?>
                <?php if (!empty($swalError)): ?>
                    <div data-swal-type="error" data-swal-title="<?= htmlspecialchars(__('admin.common.error')) ?>" data-swal-text="<?= htmlspecialchars($swalError) ?>" class="hidden"></div>
                <?php endif; ?>
                <?= \App\Navigation\Breadcrumb::render($activeRoute ?? '') ?>
                <?= $content ?>
            </main>
            <?php if (file_exists($footerPartial)) include $footerPartial; ?>
        </div>
    </div>
    <?php if (file_exists($customizerPartial)) { $showNavMode = true; include $customizerPartial; } ?>
    <?php if (file_exists($scriptsPartial)) include $scriptsPartial; ?>
</body>
</html>
