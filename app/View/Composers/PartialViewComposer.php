<?php

declare(strict_types=1);

namespace App\View\Composers;

use App\Application\Services\ForumNavigationProvider;
use App\Auth\GuestIdentityService;
use App\Auth\ImpersonationManager;
use App\Core\Config;
use App\Core\Container;
use App\Core\Routing\RouteCatalog;
use App\Core\UploadPathConfig;
use App\Domain\Enums\SystemCapability;
use App\Modules\Forum\Application\Presenter\ForumStatsPresenter;
use App\Modules\Forum\Application\Query\ForumStatsResultDto;
use App\Seo\SeoMetadata;
use App\Seo\SeoMetadataRenderer;
use App\Settings\SettingsSchemaManager;
use App\View\Components\Forum\ForumStatsComponent;
use App\View\PageBuilder\PageBuilderRenderer;
use App\View\Shell\ForumShell;
use App\View\ViewModels\HeadViewModel;
use App\View\ViewModels\ShellViewModel;

final class PartialViewComposer
{
    public static function compose(string $key, array $data): array
    {
        return match ($key) {
            'partials/head' => self::composeHead($data),
            'partials/header' => self::composeHeader($data),
            'partials/footer' => self::composeFooter($data),
            'partials/footer-content' => self::composeFooterContent($data),
            'partials/forum-statistics' => self::composeForumStatistics($data),
            'partials/guest-nickname-modal' => self::composeGuestNicknameModal($data),
            'partials/live-designer' => self::composeLiveDesigner($data),
            'partials/navigation-sidebar' => self::composeNavigationSidebar($data),
            'partials/theme-mode-toggle' => self::composeThemeModeToggle($data),
            'partials/theme-customizer' => self::composeThemeCustomizer($data),
            default => $data,
        };
    }

    private static function composeHead(array $data): array
    {
        $headModel = ($data['headViewModel'] ?? ($data['headModel'] ?? null)) instanceof HeadViewModel
            ? ($data['headViewModel'] ?? $data['headModel'])
            : new HeadViewModel(
                title: (string)($data['title'] ?? ($data['page_title'] ?? ($data['pageTitle'] ?? ''))),
                currentRoute: (string)($data['currentRoute'] ?? ($data['current_route_name'] ?? ($data['routeName'] ?? '')))
            );
        $data['headModel'] = $headModel;
        $data['headViewModel'] = $headModel;
        $data['currentLocale'] = function_exists('current_locale') ? current_locale() : 'tr';
        $seoMetadata = $data['__seoMetadata'] ?? ($data['seoMetadata'] ?? null);
        if (!($seoMetadata instanceof SeoMetadata)) {
            try {
                $container = Container::getInstance();
                $seoFactory = ($container !== null && $container->has(\App\Seo\SeoContextFactory::class))
                    ? $container->get(\App\Seo\SeoContextFactory::class)
                    : new \App\Seo\SeoContextFactory();
                $rawRoute = $headModel->currentRouteName;
                $effectiveRoute = ($rawRoute !== '' && !str_starts_with($rawRoute, '/')) ? $rawRoute : 'forum.index';
                $reqUri = (string)($_SERVER['REQUEST_URI'] ?? '/');
                $reqPath = (string)parse_url($reqUri, PHP_URL_PATH) ?: '/';
                $queryParams = $_GET ?? [];
                $pageNum = isset($data['page']) && is_numeric($data['page'])
                    ? max(1, (int)$data['page'])
                    : (isset($data['thread_page']) && is_numeric($data['thread_page'])
                        ? max(1, (int)$data['thread_page'])
                        : (isset($queryParams['page']) && is_numeric($queryParams['page']) ? max(1, (int)$queryParams['page']) : 1));
                $entity = $data['thread'] ?? ($data['category'] ?? ($data['profile'] ?? null));
                $contentType = isset($data['thread']) && $data['thread'] !== null
                    ? 'thread'
                    : (isset($data['category']) && $data['category'] !== null
                        ? 'category'
                        : (isset($data['profile']) && $data['profile'] !== null ? 'profile' : null));

                $seoMetadata = $seoFactory->createAndResolve(
                    $effectiveRoute,
                    $entity,
                    is_array($queryParams) ? $queryParams : [],
                    $pageNum,
                    (string)$data['currentLocale'],
                    $headModel->tenantId > 0 ? $headModel->tenantId : null,
                    $contentType,
                    'public',
                    $reqPath
                );
            } catch (\Throwable) {
                $seoMetadata = null;
            }
        }
        if ($seoMetadata instanceof SeoMetadata) {
            if ($headModel->pageTitle !== '' && ($seoMetadata->title === null || $seoMetadata->title === '' || $seoMetadata->title === $headModel->siteTitle)) {
                $seoMetadata->title = $headModel->fullTitle;
            }
            $currentPage = max(1, (int)($seoMetadata->pageNumber ?? 1));
            $hasNextPage = !empty($data['has_more_threads'])
                || !empty($data['hasMore'])
                || (isset($data['totalPages']) && is_numeric($data['totalPages']) && (int)$data['totalPages'] > $currentPage);
            if ($hasNextPage && $seoMetadata->nextPageUrl === null && $seoMetadata->canonicalUrl !== null && $seoMetadata->canonicalUrl !== '') {
                $baseCanonical = strtok($seoMetadata->canonicalUrl, '?') ?: $seoMetadata->canonicalUrl;
                $seoMetadata->nextPageUrl = $baseCanonical . '?page=' . ($currentPage + 1);
            }
            $data['seoMetadataHtml'] = (new SeoMetadataRenderer())->render($seoMetadata);
        } else {
            $data['seoMetadataHtml'] = '';
        }
        return $data;
    }

    private static function composeHeader(array $data): array
    {
        $container = Container::getInstance();
        $pbRenderer = $container !== null && $container->has(PageBuilderRenderer::class)
            ? $container->get(PageBuilderRenderer::class)
            : new PageBuilderRenderer();
        $data['customHeaderHtml'] = $pbRenderer->renderSavedSharedLayout('header', $data);
        $impersonation = new ImpersonationManager();
        $data['impersonationMgr'] = $impersonation;
        $data['isImpersonating'] = $impersonation->isImpersonating();
        $data['impersonatedName'] = (string)($_SESSION['username'] ?? '');
        return $data;
    }

    private static function composeFooter(array $data): array
    {
        $container = Container::getInstance();
        $pbRenderer = $container !== null && $container->has(PageBuilderRenderer::class)
            ? $container->get(PageBuilderRenderer::class)
            : new PageBuilderRenderer();
        $data['customFooterHtml'] = $pbRenderer->renderSavedSharedLayout('footer', $data);
        $shellModel = $data['shellModel'] ?? ($data['shellViewModel'] ?? null);
        $data['showShellFooter'] = !$shellModel instanceof ShellViewModel || $shellModel->isShellNodeVisible('shell-footer', 'footer');
        return $data;
    }

    private static function composeFooterContent(array $data): array
    {
        $container = Container::getInstance();
        $schema = $container !== null && $container->has(SettingsSchemaManager::class)
            ? $container->get(SettingsSchemaManager::class)
            : null;
        $customFooterText = $schema !== null ? trim((string)$schema->getSetting('site_footer_text', '')) : '';
        $footerBgSetting = $schema !== null ? trim((string)$schema->getSetting('footer_background_image', '')) : '';
        $footerBgUrl = $footerBgSetting !== '' ? UploadPathConfig::getFooterUrl($footerBgSetting) : null;
        $data['customFooterText'] = $customFooterText;
        $data['footerBgSetting'] = $footerBgSetting;
        $data['footerBgUrl'] = $footerBgUrl;
        $data['hasFooterBg'] = $footerBgUrl !== null && $footerBgUrl !== '';
        $currentUri = (string)($_SERVER['REQUEST_URI'] ?? '');
        $data['isAuthPage'] = (bool)preg_match('#^/(?:[a-z]{2}/)?(?:login|register|forgot-password|reset-password)\b#i', $currentUri);
        return $data;
    }

    private static function composeForumStatistics(array $data): array
    {
        $forumStats = $data['forumStats'] ?? ($data['stats'] ?? []);
        if (!is_array($forumStats) || $forumStats === []) {
            $forumStats = ForumStatsComponent::getGlobalStats();
        }
        $dto = ($data['forumStatsDto'] ?? null) instanceof ForumStatsResultDto
            ? $data['forumStatsDto']
            : new ForumStatsResultDto(
                threadsCount: (int)($forumStats['threads'] ?? ($forumStats['threads_count'] ?? ($forumStats['total_threads'] ?? 0))),
                postsCount: (int)($forumStats['posts'] ?? ($forumStats['posts_count'] ?? ($forumStats['total_posts'] ?? 0))),
                membersCount: (int)($forumStats['members'] ?? ($forumStats['members_count'] ?? ($forumStats['total_users'] ?? 0))),
                latestMemberName: (string)($forumStats['latest_member'] ?? '')
            );
        $data['forumStats'] = $forumStats;
        $data['dto'] = $dto;
        $data['grid'] = ForumStatsPresenter::present($dto, variant: 'compact', columns: 4);
        return $data;
    }

    private static function composeGuestNicknameModal(array $data): array
    {
        $guestService = new GuestIdentityService();
        $data['guestService'] = $guestService;
        $data['storedNickname'] = $guestService->getStoredNickname() ?? '';
        return $data;
    }

    private static function composeLiveDesigner(array $data): array
    {
        $container = Container::getInstance();
        $forumShell = $container !== null && $container->has(ForumShell::class)
            ? $container->get(ForumShell::class)
            : new ForumShell();
        $session = $_SESSION ?? [];
        $userId = (int)($session['user_id'] ?? ($session['user']['id'] ?? ($session['auth_user_id'] ?? (function_exists('current_user_id') ? current_user_id() : 0))));
        $roleId = (int)($session['role_id'] ?? ($session['user']['role_id'] ?? 0));
        $tenantId = (string)($data['contextData']['tenant_id'] ?? ($session['tenant_id'] ?? 'default'));
        $themeName = function_exists('theme_name') ? theme_name() : 'default';
        $data['forumShell'] = $forumShell;
        $data['canCustomize'] = $forumShell->canCustomize($userId, $roleId);
        $data['canPublish'] = $forumShell->canPublish($userId, $roleId);
        $data['canEditCategory'] = $forumShell->canEditCategory($userId, $roleId);
        $data['tenantId'] = $tenantId;
        $data['themeName'] = $themeName;
        $data['activeVersion'] = $forumShell->getActiveVersion($tenantId, $themeName);
        return $data;
    }

    private static function composeNavigationSidebar(array $data): array
    {
        $currentUserId = (int)(function_exists('current_user_id') ? (current_user_id() ?? 0) : 0);
        $currentTenantId = (string)($_SESSION['tenant_id'] ?? 'default');
        $currentLocale = (string)($_GET['lang'] ?? ($_SESSION['locale'] ?? 'tr'));
        $currentUri = (string)($_SERVER['REQUEST_URI'] ?? '/');
        $container = Container::getInstance();
        $navProvider = $container !== null && $container->has(ForumNavigationProvider::class)
            ? $container->get(ForumNavigationProvider::class)
            : new ForumNavigationProvider();
        $navData = $navProvider->getMenuData($currentUserId, $currentTenantId, $currentLocale);
        $currentPath = (string)parse_url($currentUri, PHP_URL_PATH);
        $currentQuery = (string)parse_url($currentUri, PHP_URL_QUERY);
        parse_str($currentQuery, $currentQueryParams);
        $normCurrentPath = rtrim($currentPath, '/') ?: '/';
        $threadsRoutePath = (string)parse_url(route('threads.index', [], $currentLocale), PHP_URL_PATH);
        $normThreadsPath = rtrim($threadsRoutePath, '/') ?: '/';
        $blogRouteUrl = RouteCatalog::getDefaultInstance()->has('blog.index') ? route('blog.index', [], $currentLocale) : '';
        $normBlogPath = rtrim((string)parse_url($blogRouteUrl, PHP_URL_PATH), '/') ?: '';
        $markActive = static function (array $links) use ($normCurrentPath, $currentQueryParams, $normThreadsPath, $normBlogPath): array {
            foreach ($links as &$link) {
                $rawLinkUrl = (string)($link['url'] ?? '/');
                $normLinkPath = rtrim((string)parse_url($rawLinkUrl, PHP_URL_PATH), '/') ?: '/';
                if ($normLinkPath === '/') {
                    $link['is_active'] = ($normCurrentPath === '/');
                    continue;
                }
                if ($normBlogPath !== '' && $normLinkPath === $normBlogPath && ($normCurrentPath === $normBlogPath || str_starts_with($normCurrentPath, $normBlogPath . '/'))) {
                    $link['is_active'] = true;
                    continue;
                }
                if ($normLinkPath !== $normCurrentPath) {
                    $link['is_active'] = false;
                    continue;
                }
                parse_str((string)parse_url($rawLinkUrl, PHP_URL_QUERY), $linkQueryParams);
                $active = true;
                if (!empty($linkQueryParams)) {
                    foreach ($linkQueryParams as $k => $v) {
                        $curVal = $currentQueryParams[$k] ?? (($k === 'sort' && $normCurrentPath === $normThreadsPath) ? 'recent' : null);
                        if (!is_scalar($curVal) || !is_scalar($v) || (string)$curVal !== (string)$v) {
                            $active = false;
                            break;
                        }
                    }
                } elseif ($normCurrentPath === $normThreadsPath && isset($currentQueryParams['sort']) && $currentQueryParams['sort'] !== 'recent') {
                    $active = false;
                }
                $link['is_active'] = $active;
            }
            unset($link);
            return $links;
        };
        $data['currentLocale'] = $currentLocale;
        $data['exploreLinks'] = $markActive((array)($navData['explore_links'] ?? ($navData['primary_links'] ?? [])));
        $data['contentLinks'] = $markActive((array)($navData['content_links'] ?? []));
        $data['personalLinks'] = $markActive((array)($navData['personal_links'] ?? ($navData['user_links'] ?? [])));
        $data['categories'] = $navData['categories'] ?? [];
        $data['cta'] = $navData['cta'] ?? null;
        $data['isAdmin'] = current_user_has_capability(SystemCapability::ADMIN_ACCESS, $currentUserId) || current_user_has_capability(SystemCapability::ROOT, $currentUserId);
        $data['normThreadsPath'] = $normThreadsPath;
        $state = (string)($_COOKIE['sidebar_state'] ?? ($data['initialSidebarState'] ?? 'full'));
        $data['sidebarNavState'] = in_array($state, ['full', 'icons', 'closed'], true) ? $state : 'full';
        return $data;
    }

    private static function composeThemeModeToggle(array $data): array
    {
        $active = (string)($data['themeMode'] ?? 'dark');
        $mode = in_array($active, ['midnight', 'dark', 'light', 'ocean'], true) ? $active : 'dark';
        $data['themeModeId'] = (string)($data['themeModeId'] ?? 'theme-toggle');
        $data['menuId'] = (string)($data['menuId'] ?? 'theme-mode-menu');
        $data['activeThemeMode'] = $mode;
        $data['modeIconClass'] = match ($mode) { 'midnight' => 'fa-moon', 'light' => 'fa-sun', 'ocean' => 'fa-cloud-rain', default => 'fa-cloud' };
        return $data;
    }

    private static function composeThemeCustomizer(array $data): array
    {
        $shell = $data['shellModel'] ?? ($data['shellViewModel'] ?? null);
        $head = $data['headModel'] ?? ($data['headViewModel'] ?? null);
        $data['isSidebarLayoutActive'] = $shell instanceof ShellViewModel ? $shell->isSidebarLayout : (bool)($data['isSidebarLayout'] ?? false);
        $data['activeCommunityPos'] = (string)($data['activeCommunityPos'] ?? 'side');
        $data['activeFontPreset'] = ($head instanceof HeadViewModel && !empty($head->fontPreset)) ? (string)$head->fontPreset : (string)($data['activeFontPreset'] ?? 'modern');
        $data['isDataSaverActive'] = function_exists('extension_active') ? extension_active('data_saver') : false;
        return $data;
    }
}
