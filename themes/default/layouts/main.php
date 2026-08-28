<?php

declare(strict_types=1);
$settingsMgr = new \App\Settings\SettingsSchemaManager();
$siteName = (string)$settingsMgr->getSetting('site_name', __('components.navbar.brand'));
$siteDesc = (string)$settingsMgr->getSetting('site_description', '');
$siteKeywords = (string)$settingsMgr->getSetting('site_keywords', '');
$siteAuthor = (string)$settingsMgr->getSetting('site_author', '');
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($locale ?? 'en') ?>" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= htmlspecialchars($siteDesc) ?>">
    <meta name="keywords" content="<?= htmlspecialchars($siteKeywords) ?>">
    <meta name="author" content="<?= htmlspecialchars($siteAuthor) ?>">
    <title><?= htmlspecialchars(($title ?? __('components.hero.title')) . ' | ' . $siteName) ?></title>
    <?= \App\View\Theme\ThemeHookEngine::getInstance()->renderHook('site_head_meta') ?>
    <?= \App\View\Theme\ThemeHookEngine::getInstance()->renderHook('thread_head_seo', isset($thread) ? [$thread] : []) ?>
    <?php if (\App\Core\Config::get('app.debug', true) === true): ?>
    <script src="https://cdn.tailwindcss.com"></script>
    <?php endif; ?>
    <link rel="stylesheet" href="<?= htmlspecialchars(theme_asset('css/style.css', 'default')) ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <meta data-swal-config
          data-swal-ok="<?= htmlspecialchars(__('admin.common.ok')) ?>"
          data-swal-cancel="<?= htmlspecialchars(__('admin.common.cancel')) ?>"
          data-swal-confirm-yes="<?= htmlspecialchars(__('admin.common.confirm_yes')) ?>"
          data-swal-confirm-no="<?= htmlspecialchars(__('admin.common.confirm_no')) ?>"
          data-swal-success="<?= htmlspecialchars(__('admin.common.success')) ?>"
          data-swal-error="<?= htmlspecialchars(__('admin.common.error')) ?>"
          data-swal-warning="<?= htmlspecialchars(__('admin.common.warning')) ?>"
          data-swal-info="<?= htmlspecialchars(__('admin.common.info')) ?>"></head>
<body class="bg-bg text-main">
    <nav class="navbar card--glass p-4 mb-6 flex justify--between items--center">
        <div class="flex gap--md items--center">
            <a href="<?= htmlspecialchars(url('/')) ?>" class="text-xl text-primary text-bold"><?= htmlspecialchars($siteName) ?></a>
            <a href="<?= htmlspecialchars(url('/admin')) ?>" class="btn btn--ghost btn--sm"><?= htmlspecialchars(__('builder.title'), ENT_QUOTES, 'UTF-8') ?></a>
            <a href="<?= htmlspecialchars(url('/admin/themes/customize')) ?>" class="btn btn--ghost btn--sm"><?= htmlspecialchars(__('builder.customizer'), ENT_QUOTES, 'UTF-8') ?></a>
        </div>
        <div class="flex gap--sm items--center">
            <button type="button" id="theme-toggle" class="btn btn--ghost btn--sm"><i class="fa-solid fa-moon"></i></button>
            <a href="<?= htmlspecialchars(url('/login')) ?>" class="btn btn--ghost btn--sm"><?= htmlspecialchars(__('components.navbar.login'), ENT_QUOTES, 'UTF-8') ?></a>
            <a href="<?= htmlspecialchars(url('/register')) ?>" class="btn btn--primary btn--sm"><?= htmlspecialchars(__('components.navbar.register'), ENT_QUOTES, 'UTF-8') ?></a>
        </div>
    </nav>
    <main class="container">
        
        <?php if (!empty($_SESSION['flash_success']) || !empty($_SESSION['success'])): ?>
            <?php $swalSuccess = $_SESSION['flash_success'] ?? $_SESSION['success']; unset($_SESSION['flash_success'], $_SESSION['success']); ?>
            <div data-swal-type="success" data-swal-toast="true" data-swal-title="<?= htmlspecialchars(__('admin.common.success')) ?>" data-swal-text="<?= htmlspecialchars($swalSuccess) ?>" class="hidden"></div>
        <?php endif; ?>
        <?php if (!empty($_SESSION['flash_error']) || !empty($_SESSION['error'])): ?>
            <?php $swalError = $_SESSION['flash_error'] ?? $_SESSION['error']; unset($_SESSION['flash_error'], $_SESSION['error']); ?>
            <div data-swal-type="error" data-swal-title="<?= htmlspecialchars(__('admin.common.error')) ?>" data-swal-text="<?= htmlspecialchars($swalError) ?>" class="hidden"></div>
        <?php endif; ?>
        <?= $content ?>
    </main>
    <footer class="card p-6 mt-8 text-center text-sm text-muted">
        <?= \App\View\Theme\ThemeHookEngine::getInstance()->renderHook('footer_social') ?>
        <p class="mb-0">&copy; <?= date('Y') ?> <?= htmlspecialchars($siteName) ?>. <?= htmlspecialchars(__('components.footer.copyright'), ENT_QUOTES, 'UTF-8') ?></p>
    </footer>
    <script type="module" src="<?= htmlspecialchars(theme_asset('js/core/app.js', 'default')) ?>"></script>
</body>
</html>
