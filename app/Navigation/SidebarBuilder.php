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
        return "
    <div class='sidebar-brand-header'>
        <a href='{$dashboardUrl}' class='sidebar-brand-link'>
            <span class='sidebar-brand-icon'>
                <i class='fa-solid fa-fire'></i>
            </span>
            <span class='brand-text sidebar-brand-text'>{$siteName}</span>
        </a>
        <button type='button' id='sidebar-close-mobile' class='sidebar-close-btn' aria-label='{$closeLabel}' title='{$closeLabel}'>
            <i class='fa-solid fa-xmark text-sm'></i>
        </button>
    </div>";
    }

    public function renderUserProfile(): string
    {
        $initials = sanitize($this->userProfile['initials']);
        $name = sanitize($this->userProfile['name']);
        $role = sanitize($this->userProfile['role']);
        $avatarUrl = !empty($this->userProfile['avatarUrl']) ? sanitize((string)$this->userProfile['avatarUrl']) : '';

        $avatarContent = $avatarUrl !== ''
            ? "<img src='{$avatarUrl}' alt='{$name}' class='sidebar-user-avatar-img admin-avatar' data-no-data-saver='true' />"
            : "<span class='sidebar-user-initials'>{$initials}</span>";

        return "
    <div class='user-profile-container sidebar-user-profile'>
        <div class='sidebar-user-avatar'>
            {$avatarContent}
            <span class='sidebar-user-status'></span>
        </div>
        <div class='user-profile-info sidebar-user-info'>
            <h4 class='sidebar-user-name'>{$name}</h4>
            <p class='sidebar-user-role'>{$role}</p>
        </div>
    </div>";
    }

    public function renderNavigation(): string
    {
        $html = "<nav class='sidebar-nav'>";
        $sections = $this->config->getSections();

        static $routeRegistry = null;
        if ($routeRegistry === null) {
            $routeRegistry = \App\Core\ConfigLoader::loadFile(\App\Core\Path::routeRegistry());
        }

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

            $html .= "<div class='sidebar-section-title {$mtClass}'>";
            $html .= sanitize($sectionTitle);
            $html .= "</div>";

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

                if ($hasChildren) {
                    $dropdownId = "dropdown-" . sanitize($item['key']);
                    $chevronRotate = $isExpanded ? 'rotate-180' : '';
                    $hiddenClass = $isExpanded ? '' : 'hidden';
                    $sanitizedLabel = sanitize($itemLabel);

                    $html .= "<div class='sidebar-item-group'>";
                    $html .= "<button type='button' data-sidebar-dropdown='{$dropdownId}' data-admin-route-parent='{$item['key']}' class='sidebar-link sidebar-link--dropdown {$activeClass}' title='{$sanitizedLabel}' aria-label='{$sanitizedLabel}'>";
                    $html .= "<div class='sidebar-link__inner'>";
                    $html .= "<span class='sidebar-link__icon {$circleClass}'>";
                    $html .= "<i class='fa-solid {$iconClass}'></i>";
                    $html .= "</span>";
                    $html .= "<span class='sidebar-link__text truncate'>{$sanitizedLabel}</span>";
                    $html .= "</div>";
                    $html .= "<i class='fa-solid fa-chevron-down sidebar-link__chevron {$chevronRotate}' data-sidebar-chevron></i>";
                    $html .= "</button>";

                    $html .= "<ul id='{$dropdownId}' class='sidebar-subnav {$hiddenClass}'>";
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
                        $subIcon = sanitize($child['icon'] ?? 'fa-circle-dot');
                        $sanitizedSubLabel = sanitize($subLabel);

                        $subActiveClass = $isSubActive ? 'sidebar-sublink--active' : '';
                        $subCircleClass = $isSubActive ? 'sidebar-sublink__icon--active' : '';

                        $html .= "<li>";
                        $html .= "<a href='{$subUrl}' data-admin-route='{$child['key']}' data-admin-route-alias='{$child['route']}' data-admin-parent='{$item['key']}' class='sidebar-sublink {$subActiveClass}' title='{$sanitizedSubLabel}' aria-label='{$sanitizedSubLabel}'>";
                        $html .= "<span class='sidebar-sublink__icon {$subCircleClass}'>";
                        $html .= "<i class='fa-solid {$subIcon}'></i>";
                        $html .= "</span>";
                        $html .= "<span class='sidebar-sublink__text truncate'>{$sanitizedSubLabel}</span>";
                        $html .= "</a>";
                        $html .= "</li>";
                    }
                    $html .= "</ul>";
                    $html .= "</div>";
                } else {
                    $sanitizedLabel = sanitize($itemLabel);
                    $html .= "<div class='sidebar-item-group'>";
                    $html .= "<a href='{$itemUrl}' data-admin-route='{$item['key']}' data-admin-route-alias='{$item['route']}' class='sidebar-link {$activeClass}' title='{$sanitizedLabel}' aria-label='{$sanitizedLabel}'>";
                    $html .= "<div class='sidebar-link__inner'>";
                    $html .= "<span class='sidebar-link__icon {$circleClass}'>";
                    $html .= "<i class='fa-solid {$iconClass}'></i>";
                    $html .= "</span>";
                    $html .= "<span class='sidebar-link__text truncate'>{$sanitizedLabel}</span>";
                    $html .= "</div>";
                    $html .= "</a>";
                    $html .= "</div>";
                }
            }
        }

        $html .= "</nav>";
        return $html;
    }

    public function render(): string
    {
        $navAriaLabel = sanitize(__('admin.header.sidebar_label'));
        $html = "<aside id='sidebar' class='admin-sidebar' aria-label='{$navAriaLabel}'>";
        $html .= $this->renderBrandHeader();
        $html .= $this->renderUserProfile();
        $html .= $this->renderNavigation();
        $html .= "</aside>";

        return $html;
    }
}
