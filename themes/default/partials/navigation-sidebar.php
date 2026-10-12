<?php

declare(strict_types=1);

$currentUserId = (int)(current_user_id() ?? 0);
$currentTenantId = (string)($_SESSION['tenant_id'] ?? 'default');
$currentLocale = (string)($_GET['lang'] ?? ($_SESSION['locale'] ?? 'tr'));
$currentUri = (string)($_SERVER['REQUEST_URI'] ?? '/');

$navProvider = function_exists('app') && app()->has(\App\Application\Services\ForumNavigationProvider::class)
    ? app(\App\Application\Services\ForumNavigationProvider::class)
    : new \App\Application\Services\ForumNavigationProvider();

$navData = $navProvider->getMenuData($currentUserId, $currentTenantId, $currentLocale);
$exploreLinks = $navData['explore_links'] ?? ($navData['primary_links'] ?? []);
$contentLinks = $navData['content_links'] ?? [];
$personalLinks = $navData['personal_links'] ?? ($navData['user_links'] ?? []);
$categories = $navData['categories'] ?? [];
$cta = $navData['cta'] ?? null;
$isAdmin = current_user_has_capability(\App\Domain\Enums\SystemCapability::ADMIN_ACCESS, $currentUserId)
    || current_user_has_capability(\App\Domain\Enums\SystemCapability::ROOT, $currentUserId);
$currentPath = (string)parse_url($currentUri, PHP_URL_PATH);
$currentQuery = (string)parse_url($currentUri, PHP_URL_QUERY);
parse_str($currentQuery, $currentQueryParams);
$normCurrentPath = rtrim($currentPath, '/') ?: '/';

$threadsRouteUrl = route('threads.index', [], $currentLocale);
$threadsRoutePath = (string)parse_url($threadsRouteUrl, PHP_URL_PATH);
$normThreadsPath = rtrim($threadsRoutePath, '/') ?: '/';

$blogRouteUrl = function_exists('route') && \App\Core\Routing\RouteCatalog::getDefaultInstance()->has('blog.index')
    ? route('blog.index', [], $currentLocale)
    : '';
$blogRoutePath = (string)parse_url($blogRouteUrl, PHP_URL_PATH);
$normBlogPath = rtrim($blogRoutePath, '/') ?: '';

$isLinkActive = static function (string $rawLinkUrl) use ($normCurrentPath, $currentQueryParams, $normThreadsPath, $normBlogPath): bool {
    $linkPath = (string)parse_url($rawLinkUrl, PHP_URL_PATH);
    $normLinkPath = rtrim($linkPath, '/') ?: '/';

    if ($normLinkPath === '/') {
        return $normCurrentPath === '/';
    }

    if ($normBlogPath !== '' && $normLinkPath === $normBlogPath && (
        $normCurrentPath === $normBlogPath
        || str_starts_with($normCurrentPath, $normBlogPath . '/')
    )) {
        return true;
    }

    if ($normLinkPath !== $normCurrentPath) {
        return false;
    }

    $linkQuery = (string)parse_url($rawLinkUrl, PHP_URL_QUERY);
    parse_str($linkQuery, $linkQueryParams);

    if (!empty($linkQueryParams)) {
        foreach ($linkQueryParams as $key => $val) {
            $currentVal = $currentQueryParams[$key] ?? null;
            if ($key === 'sort' && $currentVal === null && $normCurrentPath === $normThreadsPath) {
                $currentVal = 'recent';
            }
            if ((string)$currentVal !== (string)$val) {
                return false;
            }
        }
        return true;
    }

    if ($normCurrentPath === $normThreadsPath && isset($currentQueryParams['sort']) && $currentQueryParams['sort'] !== 'recent') {
        return false;
    }

    return true;
};

$sidebarNavState = in_array((string)($_COOKIE['sidebar_state'] ?? ($initialSidebarState ?? 'full')), ['full', 'icons', 'closed'], true)
    ? (string)($_COOKIE['sidebar_state'] ?? ($initialSidebarState ?? 'full'))
    : 'full';
?>
<nav class="layout-sidebar__nav" id="sidebar-nav"
     role="navigation" aria-label="<?= sanitize((string)__('theme.sidebar_nav.label', [], $currentLocale)) ?>"
     data-sidebar-state="<?= sanitize($sidebarNavState) ?>"
     data-threads-path="<?= sanitize($normThreadsPath) ?>">

    <div class="sidebar-nav__drawer-header">
        <span class="font-bold text-sm text-white"><?= sanitize((string)__('theme.sidebar_nav.label', [], $currentLocale)) ?></span>
        <button type="button" id="sidebar-drawer-close" class="sidebar-nav__drawer-close" aria-label="<?= sanitize((string)__('theme.sidebar_nav.close_drawer', [], $currentLocale)) ?>">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>

    <?php if ($cta !== null): ?>
        <div class="sidebar-nav__cta-wrap">
            <a href="<?= sanitize((string)$cta['url']) ?>" class="sidebar-nav__cta" data-tooltip="<?= sanitize((string)$cta['label']) ?>">
                <i class="fa-solid <?= sanitize((string)$cta['icon']) ?> sidebar-nav__cta-icon"></i>
                <span class="sidebar-nav__cta-text"><?= sanitize((string)$cta['label']) ?></span>
            </a>
        </div>
    <?php endif; ?>

    <?php if (!empty($exploreLinks)): ?>
        <div class="sidebar-nav__section">
            <span class="sidebar-nav__section-title" data-i18n-key="theme.sidebar_nav.explore"><?= sanitize((string)__('theme.sidebar_nav.explore', [], $currentLocale)) ?></span>
            <ul class="sidebar-nav__list">
                <?php foreach ($exploreLinks as $link): ?>
                    <?php
                    $linkUrl = (string)$link['url'];
                    $isActive = $isLinkActive($linkUrl);
                    ?>
                    <li class="sidebar-nav__item">
                        <a href="<?= sanitize($linkUrl) ?>"
                           class="sidebar-nav__link <?= $isActive ? 'sidebar-nav__link--active' : '' ?>"
                           data-nav-key="<?= sanitize((string)($link['key'] ?? '')) ?>"
                           data-tooltip="<?= sanitize((string)$link['label']) ?>"
                           <?= !empty($link['is_default']) ? 'data-default-sort="true"' : '' ?>
                           <?= $isActive ? 'aria-current="page"' : '' ?>>
                            <i class="fa-solid <?= sanitize((string)$link['icon']) ?> sidebar-nav__icon"></i>
                            <span class="sidebar-nav__text"><?= sanitize((string)$link['label']) ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if (!empty($contentLinks)): ?>
        <div class="sidebar-nav__section">
            <span class="sidebar-nav__section-title" data-i18n-key="theme.sidebar_nav.contents"><?= sanitize((string)__('theme.sidebar_nav.contents', [], $currentLocale)) ?></span>
            <ul class="sidebar-nav__list">
                <?php foreach ($contentLinks as $link): ?>
                    <?php
                    $linkUrl = (string)$link['url'];
                    $isActive = $isLinkActive($linkUrl);
                    ?>
                    <li class="sidebar-nav__item">
                        <a href="<?= sanitize($linkUrl) ?>"
                           class="sidebar-nav__link <?= $isActive ? 'sidebar-nav__link--active' : '' ?>"
                           data-nav-key="<?= sanitize((string)($link['key'] ?? '')) ?>"
                           data-tooltip="<?= sanitize((string)$link['label']) ?>"
                           <?= $isActive ? 'aria-current="page"' : '' ?>>
                            <i class="fa-solid <?= sanitize((string)$link['icon']) ?> sidebar-nav__icon"></i>
                            <span class="sidebar-nav__text"><?= sanitize((string)$link['label']) ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if (!empty($personalLinks) || $isAdmin): ?>
        <div class="sidebar-nav__section">
            <span class="sidebar-nav__section-title" data-i18n-key="theme.sidebar_nav.personal"><?= sanitize((string)__('theme.sidebar_nav.personal', [], $currentLocale)) ?></span>
            <ul class="sidebar-nav__list">
                <?php foreach ($personalLinks as $link): ?>
                    <?php
                    $linkUrl = (string)$link['url'];
                    $isActive = $isLinkActive($linkUrl);
                    ?>
                    <li class="sidebar-nav__item">
                        <a href="<?= sanitize($linkUrl) ?>"
                           class="sidebar-nav__link <?= $isActive ? 'sidebar-nav__link--active' : '' ?>"
                           data-nav-key="<?= sanitize((string)($link['key'] ?? '')) ?>"
                           data-tooltip="<?= sanitize((string)$link['label']) ?>"
                           <?= $isActive ? 'aria-current="page"' : '' ?>>
                            <i class="fa-solid <?= sanitize((string)$link['icon']) ?> sidebar-nav__icon"></i>
                            <span class="sidebar-nav__text"><?= sanitize((string)$link['label']) ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
                <?php if ($isAdmin): ?>
                    <li class="sidebar-nav__item">
                        <a href="<?= sanitize(function_exists('route') && \App\Core\Routing\RouteCatalog::getDefaultInstance()->has('admin.dashboard') ? route('admin.dashboard', [], $currentLocale) : (function_exists('admin_url') ? admin_url('') : route('admin.dashboard'))) ?>"
                            class="sidebar-nav__link"
                            data-tooltip="<?= sanitize((string)__('theme.sidebar_nav.admin_cp', [], $currentLocale)) ?>"
                            hx-boost="false"
                            data-full-navigation="true"
                            data-no-boost="true">
                            <i class="fa-solid fa-shield-halved sidebar-nav__icon text-primary"></i>
                            <span class="sidebar-nav__text"><?= sanitize((string)__('theme.sidebar_nav.admin_cp', [], $currentLocale)) ?></span>
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="sidebar-nav__section sidebar-nav__section--utilities">
        <ul class="sidebar-nav__list">
            <li class="sidebar-nav__item">
                <button type="button"
                        class="sidebar-nav__link sidebar-nav__link--button sidebar-nav__theme-customizer"
                        data-theme-customizer-toggle
                        data-sidebar-customizer-trigger
                        data-tooltip="<?= sanitize((string)__('admin.theme_widget.title', [], $currentLocale)) ?>"
                        aria-label="<?= sanitize((string)__('admin.theme_widget.title', [], $currentLocale)) ?>"
                        aria-expanded="false"
                        aria-controls="theme-customizer-panel">
                    <i class="fa-solid fa-palette sidebar-nav__icon text-primary" aria-hidden="true"></i>
                    <span class="sidebar-nav__text"><?= sanitize((string)__('admin.theme_widget.title', [], $currentLocale)) ?></span>
                </button>
            </li>
        </ul>
    </div>

    <div class="sidebar-nav__footer">
        <div class="sidebar-nav__badge-card">
            <div class="sidebar-nav__badge-header">
                <i class="fa-solid fa-sparkles text-primary mr-1.5 text-xs"></i>
                <span class="text-xs font-semibold text-text-secondary"><?= sanitize((string)__('theme.sidebar_nav.community', [], $currentLocale)) ?></span>
            </div>
            <div class="sidebar-nav__badge-links">
                <?php
                $popularThreadsUrl = route('threads.index', [], $currentLocale);
$popularThreadsUrl .= (str_contains($popularThreadsUrl, '?') ? '&' : '?') . 'sort=popular';
?>
                <a href="<?= sanitize($popularThreadsUrl) ?>" class="sidebar-nav__badge-pill">
                    <i class="fa-solid fa-fire text-amber-500 text-[10px]"></i>
                    <span><?= sanitize((string)__('theme.sidebar_nav.popular', [], $currentLocale)) ?></span>
                </a>
                <a href="<?= sanitize(route('categories.index', [], $currentLocale)) ?>" class="sidebar-nav__badge-pill">
                    <i class="fa-solid fa-folder-tree text-primary text-[10px]"></i>
                    <span><?= sanitize((string)__('theme.sidebar_nav.all_categories', [], $currentLocale)) ?></span>
                </a>
            </div>
        </div>
    </div>
</nav>
