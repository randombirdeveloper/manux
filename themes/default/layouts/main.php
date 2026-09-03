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
    <meta name="csrf-token" content="<?= htmlspecialchars(\App\Http\Middlewares\CsrfMiddleware::getToken(), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="manifest" href="/manifest.json" data-plugin="pwa">
    <meta name="theme-color" content="#6366F1" data-plugin="pwa">
    <link rel="alternate" type="application/atom+xml" title="<?= htmlspecialchars(__('feeds.title.site')) ?>" href="/feed">
    <title><?= htmlspecialchars(($title ?? __('components.hero.title')) . ' | ' . $siteName) ?></title>
    <?= \App\View\Theme\ThemeHookEngine::getInstance()->renderHook('site_head_meta') ?>
    <?= \App\View\Theme\ThemeHookEngine::getInstance()->renderHook('thread_head_seo', isset($thread) ? [$thread] : []) ?>
    <?= \App\View\Theme\StyleLoader::getInstance()->renderStyles() ?>
    <?= \App\View\Theme\StyleLoader::getInstance()->renderScripts(false) ?>
    <meta data-swal-config
          data-swal-ok="<?= htmlspecialchars(__('admin.common.ok')) ?>"
          data-swal-cancel="<?= htmlspecialchars(__('admin.common.cancel')) ?>"
          data-swal-confirm-yes="<?= htmlspecialchars(__('admin.common.confirm_yes')) ?>"
          data-swal-confirm-no="<?= htmlspecialchars(__('admin.common.confirm_no')) ?>"
          data-swal-success="<?= htmlspecialchars(__('admin.common.success')) ?>"
          data-swal-error="<?= htmlspecialchars(__('admin.common.error')) ?>"
          data-swal-warning="<?= htmlspecialchars(__('admin.common.warning')) ?>"
          data-swal-info="<?= htmlspecialchars(__('admin.common.info')) ?>"
          data-select-placeholder="<?= htmlspecialchars(__('admin.common.select')) ?>"
          data-selected-template="<?= htmlspecialchars(__('admin.common.selected', ['count' => ':count'])) ?>"
          data-no-options="<?= htmlspecialchars(__('admin.common.no_options')) ?>"
          data-searching="<?= htmlspecialchars(__('admin.header.searching')) ?>"
          data-search-no-results="<?= htmlspecialchars(__('admin.header.search_no_results', ['query' => ':query'])) ?>"
          data-search-failed="<?= htmlspecialchars(__('admin.header.search_failed')) ?>"
          data-unread-template="<?= htmlspecialchars(__('admin.popover.unread', ['count' => ':count'])) ?>"
          data-no-messages="<?= htmlspecialchars(__('admin.popover.no_messages')) ?>"
          data-no-notifications="<?= htmlspecialchars(__('admin.popover.no_notifications')) ?>"
          data-system-sender="<?= htmlspecialchars(__('admin.popover.system_sender')) ?>"
          data-private-message-initials="<?= htmlspecialchars(__('admin.popover.private_message_initials')) ?>">
    <?php $broadcastingConfig = require dirname(__DIR__, 3) . '/config/broadcasting.php'; $mercureConfig = $broadcastingConfig['connections']['mercure'] ?? []; ?>
    <meta data-live-config
          data-mercure-hub="<?= htmlspecialchars((string)($mercureConfig['public_url'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
          data-topic-base="<?= htmlspecialchars((string)($_ENV['APP_URL'] ?? 'http://localhost:8080'), ENT_QUOTES, 'UTF-8') ?>"
          data-user-id="<?= (int)($_SESSION['user_id'] ?? 0) ?>"
          data-readers-label="<?= htmlspecialchars(__('plugins.live_interactions.readers'), ENT_QUOTES, 'UTF-8') ?>"
          data-typing-label="<?= htmlspecialchars(__('plugins.live_interactions.typing'), ENT_QUOTES, 'UTF-8') ?>"
          data-error-title="<?= htmlspecialchars(__('admin.common.error'), ENT_QUOTES, 'UTF-8') ?>"
          data-request-failed="<?= htmlspecialchars(__('errors.bad_request'), ENT_QUOTES, 'UTF-8') ?>">
</head>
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
    <?= \App\View\Theme\StyleLoader::getInstance()->renderScripts(true) ?>
    <script src="https://cdn.jsdelivr.net/npm/htmx.org@2.0.4/dist/htmx.min.js" integrity="sha384-HGfztofotfshcF7+8n44JQL2oJmowVChPTg48S+jvZoztPfvwD79OC/LTtG6dMp+" crossorigin="anonymous"></script>
    <script src="<?= htmlspecialchars(asset('js/htmx-extensions.js'), ENT_QUOTES, 'UTF-8') ?>" integrity="<?= htmlspecialchars(asset_integrity('js/htmx-extensions.js'), ENT_QUOTES, 'UTF-8') ?>" crossorigin="anonymous"></script>
    <script src="<?= htmlspecialchars(asset('js/live-interactions.js'), ENT_QUOTES, 'UTF-8') ?>" integrity="<?= htmlspecialchars(asset_integrity('js/live-interactions.js'), ENT_QUOTES, 'UTF-8') ?>" crossorigin="anonymous"></script>
    <script src="<?= htmlspecialchars(asset('js/pwa.js'), ENT_QUOTES, 'UTF-8') ?>" integrity="<?= htmlspecialchars(asset_integrity('js/pwa.js'), ENT_QUOTES, 'UTF-8') ?>" crossorigin="anonymous" data-plugin="pwa"></script>
</body>
</html>
