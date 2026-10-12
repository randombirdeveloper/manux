<?php

declare(strict_types=1);

use App\View\ViewModels\HeadViewModel;
use App\View\Theme\StyleLoader;
use App\View\Theme\ThemeHookEngine;

$headModel = $headViewModel ?? new HeadViewModel(
    title: (string)($title ?? ($page_title ?? ($pageTitle ?? ''))),
    currentRoute: (string)($currentRoute ?? ($current_route_name ?? ($routeName ?? '')))
);
?>
<!DOCTYPE html>
<html lang="<?= sanitize($headModel->locale) ?>" data-theme="<?= sanitize($headModel->themeMode) ?>" data-theme-accent="<?= sanitize($headModel->themeAccent) ?>" data-font-preset="<?= sanitize($headModel->fontPreset) ?>" data-page-state="loading" class="<?= sanitize($headModel->themeMode) ?> <?= $headModel->themeMode === 'light' ? 'light' : 'dark' ?> <?= $headModel->accentClass ?>">
<head hx-head="merge">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= sanitize($headModel->csrfToken, 'attr') ?>">
    <meta name="user-id" content="<?= sanitize((string)$headModel->currentUserId, 'attr') ?>">
    <?php if ($headModel->currentRouteName !== ''): ?>
    <meta name="current-route" content="<?= sanitize($headModel->currentRouteName, 'attr') ?>">
    <?php endif; ?>
    <?php if ($headModel->tenantId > 0): ?>
    <meta name="tenant-id" content="<?= $headModel->tenantId ?>">
    <?php endif; ?>
    <meta name="theme-color" content="<?= $headModel->themeMode === 'light' ? '#ffffff' : '#09090b' ?>">
    <link rel="manifest" href="/manifest.json">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <?php if ($headModel->cdnUrl !== ''): ?>
    <link rel="preconnect" href="<?= sanitize($headModel->cdnUrl) ?>">
    <link rel="dns-prefetch" href="<?= sanitize($headModel->cdnUrl) ?>">
    <?php endif; ?>
    <meta name="app-config" content="<?= $headModel->getAppConfigJson() ?>">
    <meta name="htmx-config" content='{"refreshOnHistoryMiss":true,"historyCacheSize":20}'>
    <meta data-swal-config
          data-swal-ok="<?= sanitize(__('admin.common.ok')) ?>"
          data-swal-cancel="<?= sanitize(__('admin.common.cancel')) ?>"
          data-swal-confirm-yes="<?= sanitize(__('admin.common.confirm_yes')) ?>"
          data-swal-confirm-no="<?= sanitize(__('admin.common.confirm_no')) ?>"
          data-swal-success="<?= sanitize(__('admin.common.success')) ?>"
          data-swal-error="<?= sanitize(__('admin.common.error')) ?>"
          data-swal-warning="<?= sanitize(__('admin.common.warning')) ?>"
          data-swal-info="<?= sanitize(__('admin.common.info')) ?>"
          data-swal-unauthorized="<?= sanitize(__('auth.unauthorized')) ?>"
          data-select-placeholder="<?= sanitize(__('admin.common.select')) ?>"
          data-select-search-placeholder="<?= sanitize(__('admin.common.search')) ?>"
          data-selected-template="<?= sanitize(__('admin.common.selected', ['count' => ':count'])) ?>"
          data-no-options="<?= sanitize(__('admin.common.no_options')) ?>"
          data-search-empty="<?= sanitize((string)__('search_engine.empty_query_warning')) ?>"
          data-swal-forbidden="<?= sanitize(__('auth.forbidden')) ?>"
          data-swal-rate-limit="<?= sanitize(__('auth.rate_limit_exceeded')) ?>"
          data-swal-copied-msg="<?= sanitize((string)__('threads.copied_to_clipboard')) ?>"
          data-swal-share-title="<?= sanitize((string)__('threads.share_topic')) ?>"
          data-swal-share-text="<?= sanitize((string)__('threads.share_copy_link')) ?>"
          data-swal-close="<?= sanitize((string)__('admin.common.close')) ?>"
          data-swal-post-deleted="<?= sanitize((string)__('theme.postbit.delete_success')) ?>"
          data-swal-delete-confirm="<?= sanitize((string)__('theme.postbit.delete_confirm')) ?>"
          data-swal-delete-btn="<?= sanitize((string)__('theme.postbit.delete')) ?>"
          data-swal-cancel-btn="<?= sanitize((string)__('admin.common.cancel')) ?>"
          data-swal-report-title="<?= sanitize((string)__('theme.postbit.report_title')) ?>"
          data-swal-report-placeholder="<?= sanitize((string)__('theme.postbit.report_placeholder')) ?>"
          data-swal-send-btn="<?= sanitize((string)__('messages.submit')) ?>"
          data-swal-report-validation="<?= sanitize((string)__('theme.postbit.report_reason_required')) ?>"
          data-swal-report-success="<?= sanitize((string)__('theme.postbit.report_success')) ?>"
          data-swal-report-fail="<?= sanitize((string)__('theme.postbit.operation_failed')) ?>"
          data-label-copy-code="<?= sanitize((string)__('theme.postbit.copy_code')) ?>"
          data-label-code-copied="<?= sanitize((string)__('theme.postbit.code_copied')) ?>"
          data-label-expand-sig="<?= sanitize((string)__('threads.expand_signature')) ?>"
          data-label-collapse-sig="<?= sanitize((string)__('threads.collapse_signature')) ?>">
    <?php
    $seoMetadata = $__seoMetadata ?? null;
if ($seoMetadata instanceof \App\Seo\SeoMetadata) {
    if ($headModel->pageTitle !== '' && ($seoMetadata->title === null || $seoMetadata->title === '' || $seoMetadata->title === $headModel->siteTitle)) {
        $seoMetadata->title = $headModel->fullTitle;
    }
    echo (new \App\Seo\SeoMetadataRenderer())->render($seoMetadata);
} elseif (isset($__seoContext) && $__seoContext instanceof \App\Seo\SeoPageContext) {
    echo '<title>' . sanitize($headModel->fullTitle) . '</title>' . "\n";
} else {
    echo '<title>' . sanitize($headModel->fullTitle) . '</title>' . "\n";
}
?>
    <?= ThemeHookEngine::getInstance()->renderHook('site_head_meta') ?>
    <?= ThemeHookEngine::getInstance()->renderHook('thread_head_seo', isset($thread) ? [$thread] : []) ?>
    <?= ThemeHookEngine::getInstance()->renderHook('category_head_seo', isset($category) ? [$category] : []) ?>
    <?= ThemeHookEngine::getInstance()->renderHook('data_saver_head') ?>
    <?= ThemeHookEngine::getInstance()->renderHook('anime_emotes_head') ?>
    <?= ThemeHookEngine::getInstance()->renderHook('content_shield_head') ?>

    <?php StyleLoader::getInstance()->loadDefaults('forum')->enqueue('theme_fonts'); ?>
    <?= StyleLoader::getInstance()->renderStyles() ?>
    <?= StyleLoader::getInstance()->renderScripts(false) ?>
    <?= StyleLoader::getInstance()->renderNavigationManifest() ?>
</head>
<body class="site-shell" hx-boost="true" hx-ext="head-support">
    <div id="spa-progress-bar" class="spa-progress-bar" aria-hidden="true" hx-preserve="true"></div>
    <div id="spa-center-loader" class="spa-center-loader is-visible is-initial" data-loading-text="<?= sanitize((string)__('theme.navigation.loading_page')) ?>" role="status" aria-live="polite" aria-atomic="true" aria-hidden="false" hx-preserve="true">
        <span class="spa-center-loader__spinner" aria-hidden="true"></span>
    </div>
