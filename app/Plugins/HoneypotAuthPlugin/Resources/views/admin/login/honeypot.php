<?php

declare(strict_types=1);

use App\Settings\SettingsSchemaManager;

$themeManager = $themeManager ?? ($this instanceof \App\View\TemplateEngine ? $this->getThemeManager() : throw new \RuntimeException('ThemeManager not provided to template'));
$headPartial = $themeManager->resolveTemplate('admin/partials/head');
$siteName = (string)($siteName ?? __('admin.common.default_site_name'));
$siteDesc = (string)($siteDesc ?? '');
$siteKeywords = (string)($siteKeywords ?? '');
$siteAuthor = (string)($siteAuthor ?? '');
\App\View\Theme\StyleLoader::getInstance()
    ->setScope('admin')
    ->enqueue('admin_login_js');
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($_SESSION['locale'] ?? 'en') ?>" class="dark">
<head>
    <?php \App\View\ViewRenderer::include($headPartial, get_defined_vars()); ?>
</head>
<body class="bg-dark-bg text-dark-text font-outfit antialiased min-h-screen flex items-center justify-center p-4 relative overflow-hidden">
    <canvas id="particles-canvas" class="fixed inset-0 pointer-events-none z-0"></canvas>
    <div class="w-full max-w-md space-y-8 relative z-10">
        <header class="text-center space-y-3">
            <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-brand-600 text-white text-3xl">
                <i class="fa-solid fa-fire"></i>
            </div>
            <h1 class="text-3xl font-black text-white tracking-wider uppercase m-0"><?= htmlspecialchars($siteName) ?></h1>
        </header>
        <section class="bg-dark-surface/90 backdrop-blur-xl border border-dark-border rounded-2xl p-8 space-y-6">
            <?php if ($errorMessage !== null): ?>
                <div class="hidden" data-swal-type="error" data-swal-title="<?= htmlspecialchars(__('admin.common.error')) ?>" data-swal-text="<?= htmlspecialchars($errorMessage) ?>"></div>
            <?php endif; ?>
            <?= $formHtml ?>
        </section>
        <p class="text-center text-xs text-dark-muted">&copy; <?= date('Y') ?> <?= htmlspecialchars($siteName) ?> <?= htmlspecialchars(__('admin.login.footer')) ?></p>
    </div>
    <?= \App\View\Theme\StyleLoader::getInstance()->renderScripts(true) ?>
</body>
</html>
