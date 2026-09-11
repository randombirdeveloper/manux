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

        $sessionUser = $_SESSION['user']['username'] ?? $_SESSION['admin_username'] ?? __('admin.common.admin_user');
        $initials = mb_strtoupper(mb_substr($sessionUser, 0, 2, 'UTF-8'), 'UTF-8');

        $this->userProfile = array_merge([
            'initials' => $initials,
            'name' => $sessionUser,
            'role' => __('admin.modules.roles.super_admin'),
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

    public function setUserProfile(string $name, string $role, ?string $initials = null): self
    {
        $initials = $initials ?? mb_strtoupper(mb_substr($name, 0, 2, 'UTF-8'), 'UTF-8');
        $this->userProfile = [
            'initials' => $initials,
            'name' => $name,
            'role' => $role,
        ];
        return $this;
    }

    public function renderBrandHeader(): string
    {
        $dashboardUrl = function_exists('route') ? route('admin.dashboard') : (function_exists('admin_url') ? admin_url() : '/admin');
        $siteName = htmlspecialchars((string)(new \App\Settings\SettingsSchemaManager())->getSetting('site_name', __('admin.common.default_site_name')));
        return "
    <div class='sidebar-brand-header px-5 py-4 flex items-center justify-between border-b border-dark-border bg-black/20'>
        <a href='{$dashboardUrl}' class='flex items-center gap-3 font-bold text-xl no-underline tracking-wide min-w-0'>
            <span class='w-9 h-9 rounded-xl bg-brand-600 border border-brand-600 flex items-center justify-center flex-shrink-0 text-white text-lg shadow-md'>
                <i class='fa-solid fa-fire'></i>
            </span>
            <span class='brand-text font-black tracking-wider uppercase text-white truncate'>{$siteName}</span>
        </a>
        <button type='button' id='sidebar-close-mobile' class='md:hidden w-8 h-8 rounded-lg text-dark-muted hover:text-white bg-dark-bg border border-dark-border flex items-center justify-center flex-shrink-0 cursor-pointer p-0 ml-auto' title='Close'>
            <i class='fa-solid fa-xmark text-sm'></i>
        </button>
    </div>";
    }

    public function renderUserProfile(): string
    {
        $initials = htmlspecialchars($this->userProfile['initials']);
        $name = htmlspecialchars($this->userProfile['name']);
        $role = htmlspecialchars($this->userProfile['role']);

        return "
    <div class='user-profile-container px-5 py-4 border-b border-dark-border flex items-center gap-3 bg-white/[0.02]'>
        <div class='w-11 h-11 rounded-full bg-gradient-to-tr from-brand-700 to-brand-500 border border-brand-600 text-white font-bold flex items-center justify-center relative flex-shrink-0'>
            {$initials}
            <span class='w-2.5 h-2.5 bg-emerald-500 border border-dark-surface rounded-full absolute bottom-0 right-0'></span>
        </div>
        <div class='overflow-hidden user-profile-info'>
            <h4 class='text-sm font-semibold text-white m-0 truncate'>{$name}</h4>
            <p class='text-xs text-dark-muted m-0 truncate'>{$role}</p>
        </div>
    </div>";
    }

    public function renderNavigation(): string
    {
        $html = "<nav class='flex-1 px-3 py-4 overflow-y-auto space-y-1.5'>";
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
                if (is_string($plugin) && $plugin !== '' && !\App\Plugins\PluginManager::isPluginAttached($plugin)) {
                    continue;
                }

                if (!empty($item['children']) && is_array($item['children'])) {
                    $filteredChildren = [];
                    foreach ($item['children'] as $child) {
                        $childRouteKey = (string)($child['route'] ?? '');
                        $childPlugin = $child['plugin'] ?? ($routeRegistry[$childRouteKey]['plugin'] ?? null);
                        if (is_string($childPlugin) && $childPlugin !== '' && !\App\Plugins\PluginManager::isPluginAttached($childPlugin)) {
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

            $html .= "<div class='sidebar-section-title text-[11px] font-bold uppercase tracking-wider text-slate-500 px-4 py-2 {$mtClass}'>";
            $html .= htmlspecialchars($sectionTitle);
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
                $iconClass = htmlspecialchars($item['icon']);

                $activeClass = $isSelfActive
                    ? 'bg-brand-600 text-white font-semibold'
                    : ($isChildActive
                        ? 'text-white font-semibold bg-dark-hover/60 border border-white/10'
                        : 'text-dark-muted hover:bg-dark-hover hover:text-white');

                $circleClass = ($isSelfActive || $isChildActive)
                    ? 'bg-white/20 text-white'
                    : 'bg-white/5 group-hover:bg-white/10 text-dark-muted group-hover:text-white border border-white/5';

                if ($hasChildren) {
                    $dropdownId = "dropdown-" . htmlspecialchars($item['key']);
                    $chevronRotate = $isExpanded ? 'rotate-180' : '';
                    $hiddenClass = $isExpanded ? '' : 'hidden';

                    $html .= "<div class='space-y-1.5 my-2'>";
                    $html .= "<button type='button' data-sidebar-dropdown='{$dropdownId}' class='w-full group flex items-center justify-between gap-3 px-3 py-2.5 rounded-full text-sm font-medium transition-all text-left outline-none cursor-pointer {$activeClass}'>";
                    $html .= "<div class='flex items-center gap-3 overflow-hidden flex-1'>";
                    $html .= "<span class='w-8 h-8 rounded-full {$circleClass} flex items-center justify-center flex-shrink-0 text-xs transition-all'>";
                    $html .= "<i class='fa-solid {$iconClass}'></i>";
                    $html .= "</span>";
                    $html .= "<span class='truncate'>" . htmlspecialchars($itemLabel) . "</span>";
                    $html .= "</div>";
                    $html .= "<i class='fa-solid fa-chevron-down text-[10px] text-dark-muted group-hover:text-white transition-transform duration-200 flex-shrink-0 {$chevronRotate}' data-sidebar-chevron></i>";
                    $html .= "</button>";

                    $html .= "<ul id='{$dropdownId}' class='pl-3.5 pt-2 pb-2 my-2 space-y-2 border-l-2 border-brand-600/40 ml-6 transition-all {$hiddenClass}'>";
                    foreach ($item['children'] as $child) {
                        $isSubActive = $this->activeRoute === $child['key'];
                        try {
                            $subUrl = function_exists('route') ? route($child['route']) : '#';
                        } catch (\Throwable) {
                            $subUrl = '#';
                        }
                        $subLabel = function_exists('__') ? __($child['label']) : ucfirst($child['key']);
                        $subIcon = htmlspecialchars($child['icon'] ?? 'fa-circle-dot');

                        $subActiveClass = $isSubActive
                            ? 'bg-brand-600 text-white font-semibold border border-brand-500/40'
                            : 'text-dark-muted hover:text-white hover:bg-dark-hover/80 hover:translate-x-1 border border-transparent';

                        $subCircleClass = $isSubActive
                            ? 'bg-white/20 text-white'
                            : 'bg-white/5 group-hover/sub:bg-white/10 text-dark-muted group-hover/sub:text-white';

                        $html .= "<li>";
                        $html .= "<a href='{$subUrl}' class='group/sub flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-medium transition-all {$subActiveClass}'>";
                        $html .= "<span class='w-6 h-6 rounded-full {$subCircleClass} flex items-center justify-center flex-shrink-0 text-[10px] transition-all'>";
                        $html .= "<i class='fa-solid {$subIcon}'></i>";
                        $html .= "</span>";
                        $html .= "<span class='truncate'>" . htmlspecialchars($subLabel) . "</span>";
                        $html .= "</a>";
                        $html .= "</li>";
                    }
                    $html .= "</ul>";
                    $html .= "</div>";
                } else {
                    $html .= "<a href='{$itemUrl}' class='group flex items-center gap-3 px-3 py-2.5 rounded-full text-sm font-medium transition-all {$activeClass}'>";
                    $html .= "<span class='w-8 h-8 rounded-full {$circleClass} flex items-center justify-center flex-shrink-0 text-xs transition-all'>";
                    $html .= "<i class='fa-solid {$iconClass}'></i>";
                    $html .= "</span>";
                    $html .= "<span class='truncate'>" . htmlspecialchars($itemLabel) . "</span>";
                    $html .= "</a>";
                }
            }
        }

        $html .= "</nav>";
        return $html;
    }

    public function render(): string
    {
        $html = "<aside id='sidebar' class='fixed inset-y-0 left-0 -translate-x-full md:translate-x-0 md:static md:inset-auto w-64 bg-dark-surface border-r border-dark-border transition-all duration-300 flex flex-col z-50'>";
        $html .= $this->renderBrandHeader();
        $html .= $this->renderUserProfile();
        $html .= $this->renderNavigation();
        $html .= "</aside>";

        return $html;
    }
}
