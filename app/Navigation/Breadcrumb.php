<?php

declare(strict_types=1);

namespace App\Navigation;

class Breadcrumb
{
    private static array $routeLabels = [
        'dashboard' => ['parent' => 'General', 'label' => 'Dashboard', 'icon' => 'fa-chart-line'],
        'ui_showcase' => ['parent' => 'General', 'label' => 'UI Showcase', 'icon' => 'fa-palette'],
        'categories' => ['parent' => 'Content', 'label' => 'Categories', 'icon' => 'fa-folder-tree'],
        'topics' => ['parent' => 'Content', 'label' => 'Topics', 'icon' => 'fa-comments'],
        'members' => ['parent' => 'Members', 'label' => 'Members List', 'icon' => 'fa-users'],
        'roles' => ['parent' => 'Members', 'label' => 'Role Management', 'icon' => 'fa-user-shield'],
        'themes' => ['parent' => 'Appearance', 'label' => 'Themes & Compiler', 'icon' => 'fa-masks-theater'],
        'plugins' => ['parent' => 'Appearance', 'label' => 'Plugins & Extensions', 'icon' => 'fa-puzzle-piece'],
        'languages' => ['parent' => 'System', 'label' => 'Languages (i18n)', 'icon' => 'fa-language'],
        'contact' => ['parent' => 'System', 'label' => 'Contact Support', 'icon' => 'fa-headset'],
        'social' => ['parent' => 'System', 'label' => 'Social Integration', 'icon' => 'fa-share-nodes'],
        'private_messages' => ['parent' => 'System', 'label' => 'Private Messages', 'icon' => 'fa-paper-plane'],
        'settings' => ['parent' => 'System', 'label' => 'System Settings', 'icon' => 'fa-sliders'],
    ];

    public static function render(string $activeRoute = ''): string
    {
        $cleanRoute = str_replace(['admin.', 'admin_'], '', $activeRoute);
        if (empty($cleanRoute)) {
            $cleanRoute = 'dashboard';
        }

        $meta = self::$routeLabels[$cleanRoute] ?? [
            'parent' => 'Admin Panel',
            'label' => ucfirst($cleanRoute),
            'icon' => 'fa-layer-group',
        ];

        $dashboardUrl = function_exists('route') ? route('admin.dashboard') : '/admin';

        $html = "<nav class='breadcrumb-container flex items-center gap-2 text-xs py-2 px-1 text-dark-muted mb-4 select-none' aria-label='Breadcrumb'>";
        $html .= "<a href='{$dashboardUrl}' class='flex items-center gap-1.5 text-dark-muted hover:text-brand-600 font-medium transition-colors no-underline'>";
        $html .= "<i class='fa-solid fa-house text-[11px]'></i>";
        $html .= "<span>Admin</span>";
        $html .= "</a>";
        $html .= "<i class='fa-solid fa-chevron-right text-[9px] text-dark-muted/40'></i>";

        if (!empty($meta['parent']) && $meta['parent'] !== 'Admin Panel') {
            $html .= "<span class='font-medium text-dark-muted'>" . htmlspecialchars($meta['parent']) . "</span>";
            $html .= "<i class='fa-solid fa-chevron-right text-[9px] text-dark-muted/40'></i>";
        }

        $html .= "<span class='font-semibold text-white flex items-center gap-1.5'>";
        $html .= "<i class='fa-solid {$meta['icon']} text-brand-600 text-[11px]'></i>";
        $html .= "<span>" . htmlspecialchars($meta['label']) . "</span>";
        $html .= "</span>";
        $html .= "</nav>";

        return $html;
    }
}
