<?php

declare(strict_types=1);

namespace App\View\Composers;

use App\View\ViewModels\ShellViewModel;

final class HeaderViewComposer
{
    public static function compose(string $key, array $data): array
    {
        return match ($key) {
            'partials/header',
            'partials/header-nav',
            'partials/header-mobile-menu',
            'partials/header-compact' => self::composeHeaderNav($data),
            default => $data,
        };
    }

    private static function composeHeaderNav(array $data): array
    {
        $headerConfig = function_exists('header_config') ? header_config() : null;
        $isHeaderObj = is_object($headerConfig);
        $logoConfig = $isHeaderObj && method_exists($headerConfig, 'getLogoConfig') ? $headerConfig->getLogoConfig() : [];
        $rawPrimaryNav = $isHeaderObj && method_exists($headerConfig, 'getPrimaryNav') ? $headerConfig->getPrimaryNav() : [];
        $utilityConfig = $isHeaderObj && method_exists($headerConfig, 'getUtilityConfig') ? $headerConfig->getUtilityConfig() : [];

        $siteTitle = (string)($data['siteTitle'] ?? ($data['siteName'] ?? 'Manux'));
        $data['siteTitle'] = $siteTitle;
        $data['siteName'] = (string)($data['siteName'] ?? $siteTitle);

        $logoTextKey = (string)($logoConfig['text_key'] ?? '');
        $data['logoText'] = $logoTextKey !== '' ? (string)__($logoTextKey) : $siteTitle;
        $logoSubKey = (string)($logoConfig['subtitle_key'] ?? '');
        $data['logoSubtitle'] = $logoSubKey !== '' ? (string)__($logoSubKey) : '';
        $data['logoIcon'] = (string)($logoConfig['icon'] ?? 'fa-fire-flame-curved');
        $data['logoSrc'] = (string)($logoConfig['src'] ?? '');

        $currentUri = (string)($data['currentUri'] ?? ($_SERVER['REQUEST_URI'] ?? '/'));
        $currentLocale = (string)($data['currentLocale'] ?? (function_exists('current_locale') ? current_locale() : 'tr'));
        $currentUserId = (int)($data['currentUserId'] ?? (function_exists('current_user_id') ? (current_user_id() ?? ($_SESSION['user_id'] ?? 0)) : ($_SESSION['user_id'] ?? 0)));
        $currentUsername = (string)($data['currentUsername'] ?? ($_SESSION['username'] ?? ''));

        $avatar = (string)($data['currentUserAvatar'] ?? '');
        if ($avatar === '' && $currentUserId > 0 && function_exists('current_user_avatar')) {
            $avatar = (string)current_user_avatar($currentUserId);
        }
        $unreadCount = (int)($data['unreadNotificationsCount'] ?? ($currentUserId > 0 && function_exists('unread_notifications_count') ? unread_notifications_count($currentUserId) : 0));
        $isAdmin = function_exists('current_user_has_capability')
            && (current_user_has_capability('admin.access', $currentUserId) || current_user_has_capability('system.root', $currentUserId));

        $cleanCurrentPath = (string)preg_replace('#^/(?:tr|en|de|fr|es|it)(?=/|$)#', '', (string)parse_url($currentUri, PHP_URL_PATH));
        $cleanCurrentPath = rtrim($cleanCurrentPath, '/') ?: '/';
        $currentRouteName = (string)($data['currentRoute'] ?? ($data['current_route_name'] ?? ($data['routeName'] ?? '')));

        $resolvedNav = [];
        foreach ($rawPrimaryNav as $item) {
            $navRoute = (string)($item['route'] ?? '');
            $navUrl = (string)($item['url'] ?? '/');
            $labelKey = (string)($item['label_key'] ?? '');
            $navLabel = $labelKey !== '' ? (string)__($labelKey) : (string)($item['label'] ?? '');
            $navIcon = (string)($item['icon'] ?? '');
            $navPath = (string)parse_url($navUrl, PHP_URL_PATH);
            $cleanNavPath = (string)preg_replace('#^/(?:tr|en|de|fr|es|it)(?=/|$)#', '', $navPath);
            $cleanNavPath = rtrim($cleanNavPath, '/') ?: '/';

            $isActive = false;
            if ($navRoute !== '' && $currentRouteName !== '') {
                if ($navRoute === 'forum.index' || $navRoute === 'home') {
                    $isActive = ($currentRouteName === 'forum.index' || $currentRouteName === 'home');
                } else {
                    $routePrefix = (string)preg_replace('/\.index$/', '', $navRoute);
                    $isActive = ($currentRouteName === $navRoute || str_starts_with($currentRouteName, $routePrefix . '.'));
                }
            } else {
                if ($cleanNavPath === '/') {
                    $isActive = ($cleanCurrentPath === '/');
                } else {
                    $isActive = ($cleanCurrentPath === $cleanNavPath || str_starts_with($cleanCurrentPath, $cleanNavPath . '/'));
                }
            }

            $childrenRaw = (array)($item['children'] ?? []);
            $children = [];
            foreach ($childrenRaw as $child) {
                $cUrl = (string)($child['url'] ?? '#');
                $cKey = (string)($child['label_key'] ?? '');
                $children[] = [
                    'url' => function_exists('url') ? url($cUrl) : $cUrl,
                    'label' => $cKey !== '' ? (string)__($cKey) : (string)($child['label'] ?? ''),
                    'icon' => (string)($child['icon'] ?? ''),
                ];
            }

            $resolvedNav[] = [
                'route' => $navRoute,
                'url' => function_exists('url') ? url($navUrl) : $navUrl,
                'label' => $navLabel,
                'icon' => $navIcon,
                'path' => $cleanNavPath,
                'isActive' => $isActive,
                'hasChildren' => !empty($children),
                'children' => $children,
            ];
        }

        $shellModel = $data['shellModel'] ?? ($data['shellViewModel'] ?? null);
        $isShellObj = $shellModel instanceof ShellViewModel;

        $data['headerConfig'] = $headerConfig;
        $data['logoConfig'] = $logoConfig;
        $data['utilityConfig'] = $utilityConfig;
        $data['primaryNav'] = $resolvedNav;
        $data['currentUri'] = $currentUri;
        $data['currentLocale'] = $currentLocale;
        $data['currentUserId'] = $currentUserId;
        $data['currentUsername'] = $currentUsername;
        $data['currentUserAvatar'] = $avatar;
        $data['userInitials'] = mb_strtoupper(mb_substr($currentUsername !== '' ? $currentUsername : 'M', 0, 2, 'UTF-8'), 'UTF-8');
        $data['unreadNotificationsCount'] = $unreadCount;
        $data['isAdmin'] = $isAdmin;
        $data['showHeaderSearch'] = !$isShellObj || $shellModel->isShellNodeVisible('hdr-search', 'quick-search', 'header-search');
        $data['showHeaderNav'] = !$isShellObj || $shellModel->isShellNodeVisible('hdr-nav', 'header-nav');
        $data['showHeaderUtilities'] = !$isShellObj || $shellModel->isShellNodeVisible('hdr-user', 'hdr-user-menu', 'header-user-menu', 'header-account-menu');

        $rawSidebarState = (string)($data['initialSidebarState'] ?? ($_COOKIE['sidebar_state'] ?? 'full'));
        $currentSidebarState = in_array($rawSidebarState, ['full', 'icons', 'closed'], true) ? $rawSidebarState : 'full';
        $data['currentSidebarState'] = $currentSidebarState;
        $data['toggleAriaExpanded'] = $currentSidebarState !== 'closed' ? 'true' : 'false';
        $data['toggleAriaLabel'] = match ($currentSidebarState) {
            'full' => (string)__('theme.sidebar_nav.collapse_to_icons', [], $currentLocale),
            'icons' => (string)__('theme.sidebar_nav.hide_menu', [], $currentLocale),
            default => (string)__('theme.sidebar_nav.show_menu', [], $currentLocale),
        };
        $data['skipText'] = (string)__('theme.skip_to_content');

        return $data;
    }
}
