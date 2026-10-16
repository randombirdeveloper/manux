<?php

declare(strict_types=1);

namespace App\Navigation;

use App\I18n\Translator;

class MybbHeaderTabsRenderer
{
    private Translator $translator;

    public function __construct(?Translator $translator = null)
    {
        $this->translator = $translator ?? new Translator();
    }

    public function render(array $tabs, string $activeRoute): string
    {
        $html = '';

        static $routeRegistry = null;
        if ($routeRegistry === null) {
            $routeRegistry = (array)\App\Core\ConfigLoader::loadFile(\App\Core\Path::routeRegistry());
        }

        $activeClean = str_replace(['admin.', 'admin_'], '', $activeRoute);

        foreach ($tabs as $groupKey => $tab) {
            $hasChildren = isset($tab['children']) && is_array($tab['children']) && !empty($tab['children']);

            if ($hasChildren) {
                $visibleChildren = [];
                foreach ($tab['children'] as $child) {
                    $childRouteKey = (string)($child['route'] ?? '');
                    $childPlugin = $child['plugin'] ?? ($routeRegistry[$childRouteKey]['plugin'] ?? null);
                    if (is_string($childPlugin) && $childPlugin !== '' && !extension_active($childPlugin)) {
                        continue;
                    }
                    $visibleChildren[] = $child;
                }
                if (empty($visibleChildren)) {
                    continue;
                }
                $tab['children'] = $visibleChildren;

                $isGroupActive = false;
                foreach ($tab['children'] as $child) {
                    $childKey = $child['key'] ?? '';
                    $childRoute = $child['route'] ?? '';
                    $cKeyClean = str_replace(['admin.', 'admin_'], '', $childKey);
                    $cRouteClean = str_replace(['admin.', 'admin_'], '', $childRoute);

                    if ($activeRoute === $childKey || $activeRoute === $childRoute || $activeClean === $cKeyClean || $activeClean === $cRouteClean) {
                        $isGroupActive = true;
                        break;
                    }
                }
            } else {
                $tabRouteKey = (string)($tab['route'] ?? '');
                $tabPlugin = $tab['plugin'] ?? ($routeRegistry[$tabRouteKey]['plugin'] ?? null);
                if (is_string($tabPlugin) && $tabPlugin !== '' && !extension_active($tabPlugin)) {
                    continue;
                }

                $tabKey = $tab['key'] ?? $groupKey;
                $tabRoute = $tab['route'] ?? '';
                $tKeyClean = str_replace(['admin.', 'admin_'], '', $tabKey);
                $tRouteClean = str_replace(['admin.', 'admin_'], '', $tabRoute);
                $isGroupActive = ($activeRoute === $tabKey || $activeRoute === $tabRoute || $activeClean === $tKeyClean || $activeClean === $tRouteClean);
            }

            $rawLabel = $tab['label'] ?? '';
            $label = sanitize(function_exists('__') ? __($rawLabel) : $this->translator->trans($rawLabel));
            $icon = sanitize($tab['icon'] ?? 'fa-circle');

            if ($hasChildren) {
                $activeClass = $isGroupActive ? 'bg-brand-600/15 text-brand-400 border-brand-600/30' : 'text-dark-muted hover:text-white hover:bg-dark-surface border-transparent';

                $childrenHtml = '';
                foreach ($tab['children'] as $child) {
                    $childKey = $child['key'] ?? '';
                    $childRouteName = $child['route'] ?? 'admin.dashboard';
                    try {
                        $childUrl = sanitize(route($childRouteName));
                    } catch (\Throwable) {
                        $childUrl = '#';
                    }

                    $cKeyClean = str_replace(['admin.', 'admin_'], '', $childKey);
                    $cRouteClean = str_replace(['admin.', 'admin_'], '', $childRouteName);
                    $isChildActive = ($activeRoute === $childKey || $activeRoute === $childRouteName || $activeClean === $cKeyClean || $activeClean === $cRouteClean);

                    $rawChildLabel = $child['label'] ?? '';
                    $childLabel = sanitize(function_exists('__') ? __($rawChildLabel) : $this->translator->trans($rawChildLabel));
                    $childIcon = sanitize($child['icon'] ?? 'fa-circle');
                    $childActiveClass = $isChildActive ? 'bg-brand-600 text-white font-semibold' : 'text-dark-muted hover:text-white hover:bg-dark-hover';

                    $childrenHtml .= <<<HTML
                        <a href="{$childUrl}" data-admin-route="{$childKey}" data-admin-route-alias="{$childRouteName}" data-admin-parent="{$groupKey}" class="mybb-dropdown-item flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-medium no-underline transition-colors {$childActiveClass}">
                            <i class="fa-solid {$childIcon} text-xs w-4 text-center"></i>
                            <span>{$childLabel}</span>
                        </a>
HTML;
                }

                $dropdownId = "mybb-dropdown-menu-{$groupKey}";

                $html .= <<<HTML
                <div class="relative mybb-tab-group py-1" data-mybb-tab-group="{$groupKey}">
                    <button type="button" data-mybb-dropdown-toggle="{$dropdownId}" data-admin-route-parent="{$groupKey}" class="px-4 py-2 rounded-lg text-xs font-semibold flex items-center gap-2 transition-all cursor-pointer border {$activeClass}">
                        <i class="fa-solid {$icon} text-xs"></i>
                        <span>{$label}</span>
                        <i class="fa-solid fa-chevron-down text-[9px] opacity-70 transition-transform mybb-chevron"></i>
                    </button>
                    <div id="{$dropdownId}" class="hidden mybb-dropdown-menu absolute left-0 top-full pt-1.5 z-50 w-52">
                        <div class="bg-dark-surface border border-dark-border rounded-xl shadow-2xl p-1.5 space-y-1 backdrop-blur-md">
                            {$childrenHtml}
                        </div>
                    </div>
                </div>
HTML;
            } else {
                $routeName = $tab['route'] ?? 'admin.dashboard';
                try {
                    $url = sanitize(route($routeName));
                } catch (\Throwable) {
                    $url = '#';
                }
                $activeClass = $isGroupActive ? 'bg-brand-600/15 text-brand-400 border-brand-600/30' : 'text-dark-muted hover:text-white hover:bg-dark-surface border-transparent';

                $html .= <<<HTML
                <div class="py-1">
                    <a href="{$url}" data-admin-route="{$tabKey}" data-admin-route-alias="{$routeName}" class="px-4 py-2 rounded-lg text-xs font-semibold flex items-center gap-2 transition-all no-underline border {$activeClass}">
                        <i class="fa-solid {$icon} text-xs"></i>
                        <span>{$label}</span>
                    </a>
                </div>
HTML;
            }
        }

        return $html;
    }
}
