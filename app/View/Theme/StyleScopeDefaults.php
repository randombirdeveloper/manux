<?php

declare(strict_types=1);

namespace App\View\Theme;

final class StyleScopeDefaults
{
    public const array ALL_SCOPE_DEFAULT_STYLES = [
        'theme_core',
        'theme_critical',
        'theme_tokens',
        'theme_auth_css',
        'admin_tailwind',
        'tailwind_cdn',
        'admin_css',
        'admin_search_css',
        'admin_roles_css',
        'admin_table_bulk_css',
        'fontawesome',
        'sweetalert2',
        'outfit',
        'inter',
    ];

    public const array ALL_SCOPE_DEFAULT_SCRIPTS = [
        'sweetalert2_js',
        'htmx',
        'theme_app_js',
        'theme_header_js',
        'theme_mobile_bar_js',
        'theme_customizer_js',
        'admin_theme_bootstrap_js',
        'admin_utils_js',
        'csp_style_registry_js',
        'admin_sidebar_js',
        'admin_header_popovers_js',
        'admin_custom_select_js',
        'admin_table_export_js',
        'admin_upload_fields_js',
        'admin_theme_customizer_js',
        'admin_js',
        'admin_tables_sortable_js',
        'tailwind_cdn',
        'theme_auth_js',
    ];

    public function sanitizeScope(string $scope, array &$enqueuedStyles, array &$enqueuedScripts): void
    {
        if ($scope !== 'admin') {
            unset(
                $enqueuedStyles['admin_tailwind'],
                $enqueuedStyles['tailwind_cdn'],
                $enqueuedStyles['admin_css'],
                $enqueuedStyles['admin_search_css'],
                $enqueuedStyles['admin_roles_css'],
                $enqueuedStyles['admin_table_bulk_css'],
                $enqueuedScripts['tailwind_cdn'],
                $enqueuedScripts['admin_theme_bootstrap_js'],
                $enqueuedScripts['admin_utils_js'],
                $enqueuedScripts['csp_style_registry_js'],
                $enqueuedScripts['admin_sidebar_js'],
                $enqueuedScripts['admin_header_popovers_js'],
                $enqueuedScripts['admin_custom_select_js'],
                $enqueuedScripts['admin_table_export_js'],
                $enqueuedScripts['admin_upload_fields_js'],
                $enqueuedScripts['admin_theme_customizer_js'],
                $enqueuedScripts['admin_js'],
                $enqueuedScripts['admin_tables_sortable_js']
            );
        }
        if ($scope === 'auth') {
            unset(
                $enqueuedStyles['theme_core'],
                $enqueuedScripts['htmx'],
                $enqueuedScripts['theme_app_js'],
                $enqueuedScripts['theme_header_js'],
                $enqueuedScripts['theme_mobile_bar_js'],
                $enqueuedScripts['theme_customizer_js']
            );
        }
    }

    public function loadDefaults(string $scope, array &$enqueuedStyles, array &$enqueuedScripts, callable $enqueue): void
    {
        foreach (self::ALL_SCOPE_DEFAULT_STYLES as $defaultStyle) {
            unset($enqueuedStyles[$defaultStyle]);
        }
        foreach (self::ALL_SCOPE_DEFAULT_SCRIPTS as $defaultScript) {
            unset($enqueuedScripts[$defaultScript]);
        }

        if ($scope === 'auth') {
            $defaultStyles = ['theme_tokens', 'theme_critical', 'fontawesome', 'sweetalert2', 'outfit', 'inter', 'theme_auth_css'];
            $defaultScripts = ['sweetalert2_js', 'theme_auth_js'];
            foreach ($defaultStyles as $handle) {
                $enqueue($handle);
            }
            foreach ($defaultScripts as $handle) {
                $enqueue($handle);
            }
            return;
        }

        $isDebug = $this->resolveDebug();
        $defaultStyles = ['theme_core', 'fontawesome', 'sweetalert2', 'outfit'];
        $defaultScripts = ['sweetalert2_js', 'htmx', 'theme_app_js', 'theme_header_js', 'theme_mobile_bar_js'];

        if ($scope === 'admin') {
            if ($isDebug) {
                $enqueue('tailwind_cdn');
            } else {
                $defaultStyles[] = 'admin_tailwind';
            }
            $defaultStyles[] = 'admin_css';
            $defaultStyles[] = 'admin_search_css';
            $defaultScripts[] = 'admin_theme_bootstrap_js';
            $defaultScripts[] = 'admin_utils_js';
            $defaultScripts[] = 'csp_style_registry_js';
            $defaultScripts[] = 'admin_sidebar_js';
            $defaultScripts[] = 'admin_header_popovers_js';
            $defaultScripts[] = 'admin_custom_select_js';
            $defaultScripts[] = 'admin_table_export_js';
            $defaultScripts[] = 'admin_upload_fields_js';
            $defaultScripts[] = 'admin_theme_customizer_js';
            $defaultScripts[] = 'admin_js';
            $defaultScripts[] = 'admin_tables_sortable_js';
        } else {
            $defaultStyles[] = 'theme_critical';
            $defaultScripts[] = 'theme_customizer_js';
        }

        foreach ($defaultStyles as $handle) {
            $enqueue($handle);
        }

        foreach ($defaultScripts as $handle) {
            $enqueue($handle);
        }
    }

    private function resolveDebug(): bool
    {
        if (isset($_ENV['APP_DEBUG'])) {
            return filter_var($_ENV['APP_DEBUG'], FILTER_VALIDATE_BOOLEAN);
        }
        if (class_exists(\App\Core\Config::class)) {
            return (bool)\App\Core\Config::get('app.debug', false);
        }
        return false;
    }
}
