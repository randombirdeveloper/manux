<?php

declare(strict_types=1);

namespace App\Navigation;

class Breadcrumb
{
    private static array $routeLabels = [
        'dashboard' => ['parent' => 'general', 'label_key' => 'dashboard', 'icon' => 'fa-chart-line'],
        'ui_showcase' => ['parent' => 'general', 'label_key' => 'ui_showcase', 'icon' => 'fa-palette'],
        'categories' => ['parent' => 'content', 'label_key' => 'categories', 'icon' => 'fa-folder-tree'],
        'topics' => ['parent' => 'content', 'label_key' => 'topics', 'icon' => 'fa-comments'],
        'members' => ['parent' => 'members', 'label_key' => 'members_list', 'icon' => 'fa-users'],
        'roles' => ['parent' => 'members', 'label_key' => 'roles', 'icon' => 'fa-user-shield'],
        'themes' => ['parent' => 'appearance', 'label_key' => 'themes', 'icon' => 'fa-masks-theater'],
        'plugins' => ['parent' => 'appearance', 'label_key' => 'plugins', 'icon' => 'fa-puzzle-piece'],
        'languages' => ['parent' => 'system', 'label_key' => 'languages', 'icon' => 'fa-language'],
        'contact' => ['parent' => 'system', 'label_key' => 'contact', 'icon' => 'fa-headset'],
        'social' => ['parent' => 'system', 'label_key' => 'social', 'icon' => 'fa-share-nodes'],
        'private_messages' => ['parent' => 'system', 'label_key' => 'private_messages', 'icon' => 'fa-paper-plane'],
        'settings' => ['parent' => 'system', 'label_key' => 'settings', 'icon' => 'fa-sliders'],
        'announcements' => ['parent' => 'content_tools', 'label_key' => 'announcements', 'icon' => 'fa-bullhorn'],
    ];

    public static function render(string $activeRoute = ''): string
    {
        $cleanRoute = str_replace(['admin.', 'admin_'], '', $activeRoute);
        if (empty($cleanRoute)) {
            $cleanRoute = 'dashboard';
        }

        $meta = self::$routeLabels[$cleanRoute] ?? self::resolveFromSidebar($cleanRoute) ?? [
            'parent' => 'general',
            'label_key' => $cleanRoute,
            'icon' => 'fa-layer-group',
        ];

        $parentKey = "admin.nav.{$meta['parent']}";
        $rawParent = function_exists('__') ? __($parentKey) : null;
        $parentLabel = ($rawParent && $rawParent !== $parentKey) ? $rawParent : ucfirst(str_replace('_', ' ', $meta['parent']));

        $rawItem = null;
        if (!empty($meta['full_label_key']) && function_exists('__')) {
            $candidate = __((string)$meta['full_label_key']);
            if ($candidate !== '' && $candidate !== $meta['full_label_key']) {
                $rawItem = $candidate;
            }
        }

        if (!$rawItem) {
            $itemKey = "admin.nav.{$meta['label_key']}";
            $rawItem = function_exists('__') ? __($itemKey) : null;
            if (!$rawItem || $rawItem === $itemKey) {
                $moduleKey = "admin.modules.{$meta['label_key']}.title";
                $rawModule = function_exists('__') ? __($moduleKey) : null;
                if ($rawModule && $rawModule !== $moduleKey) {
                    $rawItem = $rawModule;
                } else {
                    $rawItem = ucfirst(str_replace('_', ' ', $meta['label_key']));
                }
            }
        }
        $itemLabel = $rawItem;
        $dashboardUrl = route('admin.dashboard');
        $adminTitle = function_exists('__') ? __('admin.title') : 'Admin';
        $breadcrumbAria = function_exists('__') ? __('admin.common.breadcrumb') : 'Breadcrumb';

        $html = "<nav class='admin-breadcrumb breadcrumb-container flex items-center gap-2 text-xs py-2 px-1 text-dark-muted mb-4 select-none' aria-label='" . sanitize($breadcrumbAria) . "'>";
        $html .= "<a href='{$dashboardUrl}' class='flex items-center gap-1.5 text-dark-muted hover:text-brand-600 font-medium transition-colors no-underline'>";
        $html .= "<i class='fa-solid fa-house text-[11px]'></i>";
        $html .= "<span>" . sanitize($adminTitle) . "</span>";
        $html .= "</a>";
        $html .= "<i class='fa-solid fa-chevron-right text-[9px] text-dark-muted/40'></i>";

        if (!empty($parentLabel)) {
            $html .= "<span class='font-medium text-dark-muted'>" . sanitize($parentLabel) . "</span>";
            $html .= "<i class='fa-solid fa-chevron-right text-[9px] text-dark-muted/40'></i>";
        }

        $html .= "<span class='font-semibold text-white flex items-center gap-1.5'>";
        $html .= "<i class='fa-solid {$meta['icon']} text-brand-600 text-[11px]'></i>";
        $html .= "<span>" . sanitize($itemLabel) . "</span>";
        $html .= "</span>";
        $html .= "</nav>";

        return $html;
    }

    private static function resolveFromSidebar(string $cleanRoute): ?array
    {
        $sections = (new SidebarConfig())->getSections();
        foreach ($sections as $sectionKey => $section) {
            $parentKey = (string)($section['key'] ?? $sectionKey);
            foreach (($section['items'] ?? []) as $item) {
                $itemKey = str_replace(['admin.', 'admin_'], '', (string)($item['key'] ?? ''));
                $itemRoute = str_replace(['admin.', 'admin_'], '', (string)($item['route'] ?? ''));
                if ($cleanRoute === $itemKey || $cleanRoute === $itemRoute) {
                    return [
                        'parent' => $parentKey,
                        'label_key' => $cleanRoute,
                        'full_label_key' => (string)($item['label'] ?? ''),
                        'icon' => (string)($item['icon'] ?? 'fa-layer-group'),
                    ];
                }
                foreach (($item['children'] ?? []) as $child) {
                    $childKey = str_replace(['admin.', 'admin_'], '', (string)($child['key'] ?? ''));
                    $childRoute = str_replace(['admin.', 'admin_'], '', (string)($child['route'] ?? ''));
                    if ($cleanRoute === $childKey || $cleanRoute === $childRoute) {
                        return [
                            'parent' => $parentKey,
                            'label_key' => $cleanRoute,
                            'full_label_key' => (string)($child['label'] ?? ''),
                            'icon' => (string)($child['icon'] ?? ($item['icon'] ?? 'fa-layer-group')),
                        ];
                    }
                }
            }
        }

        return null;
    }
}
