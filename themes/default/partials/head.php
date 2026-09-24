<?php

declare(strict_types=1);

$currentLocale = (string)($_GET['lang'] ?? ($_SESSION['locale'] ?? 'tr'));
$siteTitle = (string)(function_exists('config') ? config('app.name', 'Manux Forum') : (defined('APP_NAME') ? APP_NAME : 'Manux Forum'));
$rawPageTitle = (string)($title ?? ($page_title ?? ($pageTitle ?? '')));
$pageTitle = ($rawPageTitle !== '' && $rawPageTitle !== $siteTitle) ? $rawPageTitle : '';
$themeResService = function_exists('app') && app()->has(\App\Services\ThemeResolutionService::class)
    ? app(\App\Services\ThemeResolutionService::class)
    : new \App\Services\ThemeResolutionService();
$tenantIdStr = (string)($_SESSION['tenant_id'] ?? 'default');
$currentUserId = (int)($_SESSION['user_id'] ?? ($_SESSION['user']['id'] ?? ($_SESSION['auth_user_id'] ?? 0)));
$resolvedThemeDefaults = $themeResService->resolveThemeDefaults($tenantIdStr, $currentUserId > 0 ? $currentUserId : null);
$themeMode = (string)($resolvedThemeDefaults['mode'] ?? 'dark');
$themeAccent = (string)($resolvedThemeDefaults['accent'] ?? 'crimson');
$csrfToken = class_exists(\App\Http\Middlewares\CsrfMiddleware::class)
    ? \App\Http\Middlewares\CsrfMiddleware::getToken()
    : '';
$isCustomAccentHex = (bool)preg_match('/^#[0-9a-fA-F]{6}$/', $themeAccent);
$accentClass = $isCustomAccentHex ? 'accent-custom' : 'accent-' . sanitize($themeAccent);
?>
<!DOCTYPE html>
<html lang="<?= sanitize($currentLocale) ?>" data-theme="<?= sanitize($themeMode) ?>" data-theme-accent="<?= sanitize($themeAccent) ?>" class="<?= sanitize($themeMode) ?> <?= $themeMode === 'light' ? 'light' : 'dark' ?> <?= $accentClass ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= sanitize($csrfToken, 'attr') ?>">
    <meta name="user-id" content="<?= sanitize((string)$currentUserId, 'attr') ?>">
    <?php
    $currentRouteName = (string)($currentRoute ?? ($current_route_name ?? ($routeName ?? '')));
    if ($currentRouteName !== ''): ?>
    <meta name="current-route" content="<?= sanitize($currentRouteName, 'attr') ?>">
    <?php endif; ?>
    <?php
    $tenantId = (int)($_SESSION['tenant_id'] ?? 0);
    if ($tenantId > 0): ?>
    <meta name="tenant-id" content="<?= $tenantId ?>">
    <?php endif; ?>
    <?php
    $cdnUrl = function_exists('config') ? (string)config('media.cdn.url', '') : '';
    if ($cdnUrl !== ''): ?>
    <link rel="preconnect" href="<?= sanitize($cdnUrl) ?>">
    <link rel="dns-prefetch" href="<?= sanitize($cdnUrl) ?>">
    <?php endif; ?>
    <link rel="sitemap" type="application/xml" href="<?= sanitize(route('seo.sitemap'), 'url') ?>">
    <?php
    $appConfigData = [
        'routes' => [
            'login' => sanitize(route('login'), 'url'),
            'register' => sanitize(route('register'), 'url'),
            'home' => sanitize(route('forum.index'), 'url'),
        ],
        'api' => [
            'feedDiscover' => sanitize(route('api.v1.get.feed.discover'), 'url'),
            'feedEvents' => sanitize(route('api.v1.post.feed.events'), 'url'),
            'feedFeedback' => sanitize(route('api.v1.post.feed.feedback'), 'url'),
            'userFeedPreferences' => sanitize(route('api.v1.put.user.feed-preferences'), 'url'),
            'userFeedReset' => sanitize(route('api.v1.post.user.feed-preferences.reset-learning'), 'url'),
            'notifications' => sanitize(route('api.v1.get.notifications'), 'url'),
            'notificationsMarkAllRead' => sanitize(route('api.v1.post.notifications.mark_all_read'), 'url'),
            'socialPrivacy' => sanitize(route('api.v1.post.social.privacy'), 'url'),
            'socialBirthday' => sanitize(route('api.v1.post.social.birthday'), 'url'),
            'socialCover' => sanitize(route('api.v1.put.social.cover'), 'url'),
            'socialCoverUpload' => sanitize(route('api.v1.post.social.cover.upload'), 'url'),
            'socialAvatarUpload' => sanitize(route('api.v1.post.social.avatar.upload'), 'url'),
            'socialFollowTemplate' => sanitize(str_replace('/0', '/:id', route('api.v1.post.social.follow', ['id' => 0])), 'url'),
            'socialUnfollowTemplate' => sanitize(str_replace('/0', '/:id', route('api.v1.post.social.unfollow', ['id' => 0])), 'url'),
            'socialFriendRequestTemplate' => sanitize(str_replace('/0', '/:id', route('api.v1.post.social.friend_request', ['id' => 0])), 'url'),
            'socialFriendAcceptTemplate' => sanitize(str_replace('/0', '/:id', route('api.v1.post.social.friend_accept', ['id' => 0])), 'url'),
            'socialFriendRejectTemplate' => sanitize(str_replace('/0', '/:id', route('api.v1.post.social.friend_reject', ['id' => 0])), 'url'),
            'socialFriendRemoveTemplate' => sanitize(str_replace('/0', '/:id', route('api.v1.post.social.friend_remove', ['id' => 0])), 'url'),
            'searchInstant' => sanitize(route('api.v1.get.search.instant'), 'url'),
            'markdownPreview' => sanitize(route('api.v1.post.markdown.preview'), 'url'),
            'reports' => sanitize(route('api.v1.post.reports'), 'url'),
            'themePreferences' => sanitize(route('api.v1.put.user.theme.preferences'), 'url'),
            'threadBookmarkTemplate' => sanitize(str_replace('/0', '/:id', route('api.v1.post.threads.thread_id.bookmark', ['threadId' => 0])), 'url'),
            'threadSubscribeTemplate' => sanitize(str_replace('/0', '/:id', route('api.v1.post.threads.thread_id.subscribe', ['threadId' => 0])), 'url'),
        ],
        'themeDefaults' => $resolvedThemeDefaults,
    ];
    ?>
    <meta name="app-config" content="<?= sanitize(json_encode($appConfigData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) ?>">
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
    $seoContext = $__seoContext ?? null;
    if (!$seoContext instanceof \App\Seo\SeoPageContext && function_exists('app') && app()->has(\App\Seo\Contracts\SeoMetadataResolverInterface::class)) {
        $pageNumber = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
        $contentType = isset($thread) ? 'thread' : (isset($category) ? 'category' : (isset($user) ? 'profile' : 'home'));
        $entity = $thread ?? ($category ?? ($user ?? null));
        $seoContext = new \App\Seo\SeoPageContext(
            tenantId: (int)($_SESSION['tenant_id'] ?? 1),
            routeName: (string)($currentRouteName ?? 'web.page'),
            locale: $currentLocale,
            page: $pageNumber,
            queryParams: $_GET ?? [],
            visibility: 'public',
            contentType: $contentType,
            entity: $entity,
            revision: null,
            baseUrl: function_exists('site_url') ? rtrim(site_url(''), '/') : rtrim((string)(function_exists('config') ? config('app.url', '') : ''), '/'),
            requestPath: (string)($_SERVER['REQUEST_URI'] ?? '/')
        );
    }
    if ($seoContext instanceof \App\Seo\SeoPageContext && function_exists('app') && app()->has(\App\Seo\Contracts\SeoMetadataResolverInterface::class)) {
        $seoResolver = app(\App\Seo\Contracts\SeoMetadataResolverInterface::class);
        $seoMeta = $seoResolver->resolve($seoContext);

        $resolvedTitle = '';
        if ($pageTitle !== '') {
            $resolvedTitle = $pageTitle;
        } elseif ($seoMeta->hasTitle() && $seoMeta->title !== $siteTitle) {
            $resolvedTitle = $seoMeta->title;
        }

        if ($resolvedTitle !== '') {
            $seoMeta->title = str_ends_with($resolvedTitle, ' - ' . $siteTitle)
                ? $resolvedTitle
                : $resolvedTitle . ' - ' . $siteTitle;
        } else {
            $seoMeta->title = $siteTitle;
        }

        echo (new \App\Seo\SeoMetadataRenderer())->render($seoMeta);
    } else {
        $fullTitle = ($pageTitle !== '') ? ($pageTitle . ' - ' . $siteTitle) : $siteTitle;
        echo '<title>' . sanitize($fullTitle) . '</title>' . "\n";
    }
    ?>
    <?= \App\View\Theme\ThemeHookEngine::getInstance()->renderHook('site_head_meta') ?>
    <?= \App\View\Theme\ThemeHookEngine::getInstance()->renderHook('thread_head_seo', isset($thread) ? [$thread] : []) ?>
    <?= \App\View\Theme\ThemeHookEngine::getInstance()->renderHook('category_head_seo', isset($category) ? [$category] : []) ?>
    <?= \App\View\Theme\ThemeHookEngine::getInstance()->renderHook('data_saver_head') ?>
    
    <?php \App\View\Theme\StyleLoader::getInstance()->loadDefaults('forum')->enqueue('theme_fonts'); ?>
    <?= \App\View\Theme\StyleLoader::getInstance()->renderStyles() ?>
    
    <?= \App\View\Theme\StyleLoader::getInstance()->renderScripts(false) ?>
</head>
<body class="site-shell" hx-boost="true">
    <div id="spa-progress-bar" class="spa-progress-bar" aria-hidden="true" hx-preserve="true"></div>
