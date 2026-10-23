<?php

declare(strict_types=1);

namespace App\Navigation;

class SidebarBuilder
{
    private SidebarConfig $config;
    private string $activeRoute;
    private array $userProfile;

    public function __construct(string $activeRoute = '', ?SidebarConfig $config = null, array $userProfile = [])
    {
        $this->activeRoute = $activeRoute;
        $this->config = $config ?? new SidebarConfig();

        $sessionUser = (string)($_SESSION['user']['username'] ?? $_SESSION['user']['user_name'] ?? $_SESSION['username'] ?? $_SESSION['user_name'] ?? $_SESSION['admin_username'] ?? __('admin.common.admin_user'));
        $initials = mb_strtoupper(mb_substr($sessionUser, 0, 2, 'UTF-8'), 'UTF-8');
        $avatarUrl = function_exists('current_user_avatar') ? current_user_avatar() : \App\Http\Helpers\WebAuthHelper::getUserAvatar();

        $this->userProfile = array_merge([
            'initials' => $initials,
            'name' => $sessionUser,
            'role' => __('admin.modules.roles.super_admin'),
            'avatarUrl' => $avatarUrl,
        ], $userProfile);
    }

    public static function create(string $activeRoute = ''): self
    {
        return new self($activeRoute);
    }

    public function setConfig(SidebarConfig $config): self
    {
        $this->config = $config;
        return $this;
    }

    public function setUserProfile(string $name, string $role, ?string $initials = null, ?string $avatarUrl = null): self
    {
        $initials = $initials ?? mb_strtoupper(mb_substr($name, 0, 2, 'UTF-8'), 'UTF-8');
        $this->userProfile = [
            'initials' => $initials,
            'name' => $name,
            'role' => $role,
            'avatarUrl' => $avatarUrl !== null ? $avatarUrl : (function_exists('current_user_avatar') ? current_user_avatar() : \App\Http\Helpers\WebAuthHelper::getUserAvatar()),
        ];
        return $this;
    }

    public function renderBrandHeader(): string
    {
        $dashboardUrl = route('admin.dashboard');
        $siteName = sanitize((string)(new \App\Settings\SettingsSchemaManager())->getSetting('site_name', __('admin.common.default_site_name')));
        $closeLabel = sanitize(__('admin.common.close'));
        return trim(\App\Core\FileLoader::capture('theme.default.admin.navigation_sidebar', [
            'sidebarMode' => 'brand',
            'dashboardUrl' => $dashboardUrl,
            'siteName' => $siteName,
            'closeLabel' => $closeLabel,
        ]));
    }

    public function renderUserProfile(): string
    {
        $initials = sanitize($this->userProfile['initials']);
        $name = sanitize($this->userProfile['name']);
        $role = sanitize($this->userProfile['role']);
        $avatarUrl = !empty($this->userProfile['avatarUrl']) ? sanitize((string)$this->userProfile['avatarUrl']) : '';

        return trim(\App\Core\FileLoader::capture('theme.default.admin.navigation_sidebar', [
            'sidebarMode' => 'profile',
            'initials' => $initials,
            'name' => $name,
            'role' => $role,
            'avatarUrl' => $avatarUrl,
        ]));
    }

    public function renderNavigation(): string
    {
        $sections = $this->config->getSections();

        static $routeRegistry = null;
        if ($routeRegistry === null) {
            $routeRegistry = \App\Core\ConfigLoader::loadFile(\App\Core\Path::routeRegistry());
        }

        $renderedSections = [];
        foreach ($sections as $sectionKey => $section) {
            $visibleItems = [];
            foreach ($section['items'] as $item) {
                $routeKey = (string)($item['route'] ?? '');
                $plugin = $item['plugin'] ?? ($routeRegistry[$routeKey]['plugin'] ?? null);
                if (is_string($plugin) && $plugin !== '' && !extension_active($plugin)) {
                    continue;
                }

                if (!empty($item['children']) && is_array($item['children'])) {
                    $filteredChildren = [];
                    foreach ($item['children'] as $child) {
                        $childRouteKey = (string)($child['route'] ?? '');
                        $childPlugin = $child['plugin'] ?? ($routeRegistry[$childRouteKey]['plugin'] ?? null);
                        if (is_string($childPlugin) && $childPlugin !== '' && !extension_active($childPlugin)) {
                            continue;
                        }
                        $filteredChildren[] = $child;
                    }
                    $item['children'] = $filteredChildren;
                    if (empty($filteredChildren) && empty($item['route'])) {
                        continue;
                    }
                }

                $visibleItems[] = $item;
            }

            if (empty($visibleItems)) {
                continue;
            }

            $sectionTitle = function_exists('__') ? __($section['title']) : ucfirst($sectionKey);
            $mtClass = $sectionKey !== array_key_first($sections) ? 'mt-5' : '';
            $preparedItems = [];

            foreach ($visibleItems as $item) {
                $hasChildren = !empty($item['children']) && is_array($item['children']);
                $activeClean = str_replace(['admin.', 'admin_'], '', $this->activeRoute);
                $itemKeyClean = str_replace(['admin.', 'admin_'], '', $item['key']);
                $itemRouteClean = str_replace(['admin.', 'admin_'], '', $item['route']);

                $isSelfActive = ($this->activeRoute === $item['key'])
                    || ($this->activeRoute === $item['route'])
                    || ($activeClean === $itemKeyClean)
                    || ($activeClean === $itemRouteClean);

                $isChildActive = false;
                if ($hasChildren) {
                    foreach ($item['children'] as $child) {
                        $childKeyClean = str_replace(['admin.', 'admin_'], '', $child['key']);
                        $childRouteClean = str_replace(['admin.', 'admin_'], '', $child['route']);
                        if ($this->activeRoute === $child['key']
                            || $this->activeRoute === $child['route']
                            || $activeClean === $childKeyClean
                            || $activeClean === $childRouteClean) {
                            $isChildActive = true;
                            break;
                        }
                    }
                }
                $isExpanded = $isSelfActive || $isChildActive;

                try {
                    $itemUrl = function_exists('route') ? route($item['route']) : '#';
                } catch (\Throwable) {
                    $itemUrl = '#';
                }
                $itemLabel = function_exists('__') ? __($item['label']) : ucfirst($item['key']);
                $iconClass = sanitize($item['icon']);

                $activeClass = $isSelfActive
                    ? 'sidebar-link--active'
                    : ($isChildActive
                        ? 'sidebar-link--parent-active'
                        : '');

                $circleClass = ($isSelfActive || $isChildActive) ? 'sidebar-link__icon--active' : '';
                $sanitizedLabel = sanitize($itemLabel);

                $preparedChildren = [];
                if ($hasChildren) {
                    foreach ($item['children'] as $child) {
                        $childKeyClean = str_replace(['admin.', 'admin_'], '', $child['key']);
                        $childRouteClean = str_replace(['admin.', 'admin_'], '', $child['route']);
                        $isSubActive = ($this->activeRoute === $child['key'])
                            || ($this->activeRoute === $child['route'])
                            || ($activeClean === $childKeyClean)
                            || ($activeClean === $childRouteClean);
                        try {
                            $subUrl = function_exists('route') ? route($child['route']) : '#';
                        } catch (\Throwable) {
                            $subUrl = '#';
                        }
                        $subLabel = function_exists('__') ? __($child['label']) : ucfirst($child['key']);
                        $preparedChildren[] = [
                            'url' => $subUrl,
                            'key' => $child['key'],
                            'route' => $child['route'],
                            'activeClass' => $isSubActive ? 'sidebar-sublink--active' : '',
                            'circleClass' => $isSubActive ? 'sidebar-sublink__icon--active' : '',
                            'icon' => sanitize($child['icon'] ?? 'fa-circle-dot'),
                            'label' => sanitize($subLabel),
                        ];
                    }
                }

                $preparedItems[] = [
                    'hasChildren' => $hasChildren,
                    'dropdownId' => 'dropdown-' . sanitize($item['key']),
                    'key' => $item['key'],
                    'route' => $item['route'],
                    'url' => $itemUrl,
                    'activeClass' => $activeClass,
                    'circleClass' => $circleClass,
                    'iconClass' => $iconClass,
                    'label' => $sanitizedLabel,
                    'chevronRotate' => $isExpanded ? 'rotate-180' : '',
                    'hiddenClass' => $isExpanded ? '' : 'hidden',
                    'children' => $preparedChildren,
                ];
            }

            $renderedSections[] = [
                'mtClass' => $mtClass,
                'title' => sanitize($sectionTitle),
                'items' => $preparedItems,
            ];
        }

        return trim(\App\Core\FileLoader::capture('theme.default.admin.navigation_sidebar', [
            'sidebarMode' => 'nav',
            'renderedSections' => $renderedSections,
        ]));
    }

    public function render(): string
    {
        $navAriaLabel = sanitize(__('admin.header.sidebar_label'));
        return trim(\App\Core\FileLoader::capture('theme.default.admin.navigation_sidebar', [
            'sidebarMode' => 'aside',
            'navAriaLabel' => $navAriaLabel,
            'brandHtml' => $this->renderBrandHeader(),
            'profileHtml' => $this->renderUserProfile(),
            'navHtml' => $this->renderNavigation(),
        ]));
    }
}
