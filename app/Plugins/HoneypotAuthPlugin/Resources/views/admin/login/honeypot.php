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
<html lang="<?= htmlspecialchars($_SESSION['locale'] ?? 'en') ?>" class="dark admin-ui" hidden>
<head>
    <?php \App\View\ViewRenderer::include($headPartial, get_defined_vars()); ?>
</head>
<body class="admin-login">
    <canvas id="particles-canvas" class="fixed inset-0 pointer-events-none z-0"></canvas>
    <div class="admin-login__content">
        <header class="admin-login__brand">
            <div class="admin-login__logo">
                <i class="fa-solid fa-fire"></i>
            </div>
            <h1 class="admin-login__title"><?= htmlspecialchars($siteName) ?></h1>
        </header>
        <section class="admin-login__card admin-card">
            <?php if ($errorMessage !== null): ?>
                <div class="hidden" data-swal-type="error" data-swal-title="<?= htmlspecialchars(__('admin.common.error')) ?>" data-swal-text="<?= htmlspecialchars($errorMessage) ?>"></div>
            <?php endif; ?>
            <?= $formHtml ?>
        </section>
        <p class="admin-login__footer">&copy; <?= date('Y') ?> <?= htmlspecialchars($siteName) ?> <?= htmlspecialchars(__('admin.login.footer')) ?></p>
    </div>
    <?= \App\View\Theme\StyleLoader::getInstance()->renderScripts(true) ?>
</body>
</html>
