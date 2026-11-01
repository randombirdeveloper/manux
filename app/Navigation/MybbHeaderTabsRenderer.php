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
        static $routeRegistry = null;
        if ($routeRegistry === null) {
            $routeRegistry = (array)\App\Core\ConfigLoader::loadFile(\App\Core\Path::routeRegistry());
        }

        $activeClean = str_replace(['admin.', 'admin_'], '', $activeRoute);
        $preparedTabs = [];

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
                    $childKey = (string)($child['key'] ?? '');
                    $childRoute = (string)($child['route'] ?? '');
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

                $tabKey = (string)($tab['key'] ?? $groupKey);
                $tabRoute = (string)($tab['route'] ?? '');
                $tKeyClean = str_replace(['admin.', 'admin_'], '', $tabKey);
                $tRouteClean = str_replace(['admin.', 'admin_'], '', $tabRoute);
                $isGroupActive = ($activeRoute === $tabKey || $activeRoute === $tabRoute || $activeClean === $tKeyClean || $activeClean === $tRouteClean);
            }

            $rawLabel = (string)($tab['label'] ?? '');
            $label = sanitize(function_exists('__') ? __($rawLabel) : $this->translator->trans($rawLabel));
            $icon = sanitize((string)($tab['icon'] ?? 'fa-circle'));
            $activeClass = $isGroupActive
                ? 'bg-brand-600/15 text-brand-400 border-brand-600/30'
                : 'text-dark-muted hover:text-white hover:bg-dark-surface border-transparent';

            if ($hasChildren) {
                $preparedChildren = [];
                foreach ($tab['children'] as $child) {
                    $childKey = (string)($child['key'] ?? '');
                    $childRouteName = (string)($child['route'] ?? 'admin.dashboard');
                    try {
                        $childUrl = sanitize(route($childRouteName));
                    } catch (\Throwable) {
                        $childUrl = '#';
                    }

                    $cKeyClean = str_replace(['admin.', 'admin_'], '', $childKey);
                    $cRouteClean = str_replace(['admin.', 'admin_'], '', $childRouteName);
                    $isChildActive = ($activeRoute === $childKey || $activeRoute === $childRouteName || $activeClean === $cKeyClean || $activeClean === $cRouteClean);

                    $rawChildLabel = (string)($child['label'] ?? '');
                    $childLabel = sanitize(function_exists('__') ? __($rawChildLabel) : $this->translator->trans($rawChildLabel));
                    $childIcon = sanitize((string)($child['icon'] ?? 'fa-circle'));
                    $childActiveClass = $isChildActive
                        ? 'bg-brand-600 text-white font-semibold'
                        : 'text-dark-muted hover:text-white hover:bg-dark-hover';

                    $preparedChildren[] = [
                        'url' => $childUrl,
                        'key' => $childKey,
                        'route' => $childRouteName,
                        'activeClass' => $childActiveClass,
                        'icon' => $childIcon,
                        'label' => $childLabel,
                    ];
                }

                $preparedTabs[] = [
                    'hasChildren' => true,
                    'groupKey' => (string)$groupKey,
                    'dropdownId' => 'mybb-dropdown-menu-' . $groupKey,
                    'activeClass' => $activeClass,
                    'icon' => $icon,
                    'label' => $label,
                    'children' => $preparedChildren,
                ];
            } else {
                $routeName = (string)($tab['route'] ?? 'admin.dashboard');
                try {
                    $url = sanitize(route($routeName));
                } catch (\Throwable) {
                    $url = '#';
                }

                $preparedTabs[] = [
                    'hasChildren' => false,
                    'key' => (string)($tab['key'] ?? $groupKey),
                    'route' => $routeName,
                    'url' => $url,
                    'activeClass' => $activeClass,
                    'icon' => $icon,
                    'label' => $label,
                ];
            }
        }

        return trim(\App\Core\FileLoader::capture('theme.default.admin.navigation_mybb_header', [
            'mybbMode' => 'tabs',
            'preparedTabs' => $preparedTabs,
        ]));
    }
}
