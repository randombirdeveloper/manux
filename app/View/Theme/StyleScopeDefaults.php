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
        'admin_css',
        'admin_login_css',
        'admin_search_css',
        'admin_roles_css',
        'admin_table_bulk_css',
        'fontawesome',
        'sweetalert2',
        'outfit',
        'inter',
        'jetbrains_mono',
    ];

    public const array ALL_SCOPE_DEFAULT_SCRIPTS = [
        'page_ready_js',
        'sweetalert2_js',
        'htmx',
        'htmx_ext_head',
        'htmx_ext_preload',
        'asset_manager_js',
        'admin_spa_navigation_js',
        'theme_app_js',
        'theme_header_js',
        'theme_mobile_bar_js',
        'theme_customizer_js',
        'admin_theme_bootstrap_js',
        'admin_utils_js',
        'csp_style_registry_js',
        'admin_sidebar_js',
        'admin_search_js',
        'admin_header_popovers_js',
        'admin_custom_select_js',
        'admin_table_export_js',
        'admin_upload_fields_js',
        'admin_theme_customizer_js',
        'admin_js',
        'admin_tables_sortable_js',
        'admin_login_js',
        'theme_auth_js',
    ];

    public function sanitizeScope(string $scope, array &$enqueuedStyles, array &$enqueuedScripts): void
    {
        if ($scope !== 'forum' && $scope !== \App\Domain\Enums\RouteScope::ADMIN->value) {
            unset($enqueuedScripts['htmx_ext_head'], $enqueuedScripts['htmx_ext_preload'], $enqueuedScripts['asset_manager_js']);
        }
        if ($scope !== \App\Domain\Enums\RouteScope::ADMIN->value) {
            unset(
                $enqueuedStyles['admin_css'],
                $enqueuedStyles['admin_search_css'],
                $enqueuedStyles['admin_roles_css'],
                $enqueuedStyles['admin_table_bulk_css'],
                $enqueuedScripts['admin_spa_navigation_js'],
                $enqueuedScripts['admin_theme_bootstrap_js'],
                $enqueuedScripts['admin_utils_js'],
                $enqueuedScripts['csp_style_registry_js'],
                $enqueuedScripts['admin_sidebar_js'],
                $enqueuedScripts['admin_search_js'],
                $enqueuedScripts['admin_header_popovers_js'],
                $enqueuedScripts['admin_custom_select_js'],
                $enqueuedScripts['admin_table_export_js'],
                $enqueuedScripts['admin_upload_fields_js'],
                $enqueuedScripts['admin_theme_customizer_js'],
                $enqueuedScripts['admin_js'],
                $enqueuedScripts['admin_tables_sortable_js']
            );
        }
        if ($scope !== 'admin_login') {
            unset(
                $enqueuedStyles['admin_login_css'],
                $enqueuedScripts['admin_login_js']
            );
        }
        if ($scope === 'auth') {
            unset(
                $enqueuedStyles['theme_core'],
                $enqueuedScripts['htmx'],
                $enqueuedScripts['htmx_ext_head'],
                $enqueuedScripts['htmx_ext_preload'],
                $enqueuedScripts['asset_manager_js'],
                $enqueuedScripts['admin_spa_navigation_js'],
                $enqueuedScripts['theme_app_js'],
                $enqueuedScripts['theme_header_js'],
                $enqueuedScripts['theme_mobile_bar_js'],
                $enqueuedScripts['theme_customizer_js']
            );
        }
        if ($scope === 'admin_login') {
            unset(
                $enqueuedStyles['theme_core'],
                $enqueuedScripts['htmx'],
                $enqueuedScripts['htmx_ext_head'],
                $enqueuedScripts['htmx_ext_preload'],
                $enqueuedScripts['asset_manager_js'],
                $enqueuedScripts['admin_spa_navigation_js'],
                $enqueuedScripts['theme_app_js'],
                $enqueuedScripts['theme_header_js'],
                $enqueuedScripts['theme_mobile_bar_js'],
                $enqueuedScripts['theme_customizer_js']
            );
        }
    }

    public function loadDefaults(
        string $scope,
        array &$enqueuedStyles,
        array &$enqueuedScripts,
        callable $enqueue,
        array &$registry = []
    ): void {
        $hasRegistry = func_num_args() >= 5;
        $defaultStyleSet = array_flip(self::ALL_SCOPE_DEFAULT_STYLES);
        $defaultScriptSet = array_flip(self::ALL_SCOPE_DEFAULT_SCRIPTS);

        $customStyles = [];
        foreach ($enqueuedStyles as $handle => $val) {
            if (!isset($defaultStyleSet[$handle]) && (!isset($registry[$handle]) || empty($registry[$handle]['theme_managed']))) {
                $customStyles[] = (string)$handle;
            }
        }
        $customScripts = [];
        foreach ($enqueuedScripts as $handle => $val) {
            if (!isset($defaultScriptSet[$handle]) && (!isset($registry[$handle]) || empty($registry[$handle]['theme_managed']))) {
                $customScripts[] = (string)$handle;
            }
        }

        $enqueuedStyles = [];
        $enqueuedScripts = [];

        if ($scope === 'auth') {
            $defaultStyles = ['theme_tokens', 'theme_critical', 'fontawesome', 'sweetalert2', 'outfit', 'inter', 'theme_auth_css'];
            $defaultScripts = ['page_ready_js', 'sweetalert2_js', 'theme_auth_js'];
            foreach ($defaultStyles as $handle) {
                $enqueue($handle);
            }
            foreach ($defaultScripts as $handle) {
                $enqueue($handle);
            }
            if ($hasRegistry) {
                ThemeAssetRegistry::sync($registry, $enqueuedStyles, $enqueuedScripts, $scope, $enqueue);
            }
            foreach ($customStyles as $handle) {
                $enqueue($handle);
            }
            foreach ($customScripts as $handle) {
                $enqueue($handle);
            }
            return;
        }

        if ($scope === 'admin_login') {
            $defaultStyles = ['theme_tokens', 'admin_login_css', 'fontawesome', 'sweetalert2', 'outfit', 'inter', 'jetbrains_mono'];
            $defaultScripts = ['page_ready_js', 'sweetalert2_js', 'admin_login_js'];
            foreach ($defaultStyles as $handle) {
                $enqueue($handle);
            }
            foreach ($defaultScripts as $handle) {
                $enqueue($handle);
            }
            foreach ($customStyles as $handle) {
                $enqueue($handle);
            }
            foreach ($customScripts as $handle) {
                $enqueue($handle);
            }
            return;
        }

        if ($scope === \App\Domain\Enums\RouteScope::ADMIN->value) {
            $defaultStyles = ['admin_css', 'fontawesome', 'sweetalert2', 'outfit', 'inter'];
            $defaultScripts = [
                'page_ready_js',
                'sweetalert2_js',
                'htmx',
                'htmx_ext_head',
                'htmx_ext_preload',
                'asset_manager_js',
                'admin_spa_navigation_js',
                'admin_theme_bootstrap_js',
                'admin_utils_js',
                'csp_style_registry_js',
                'admin_sidebar_js',
                'admin_search_js',
                'admin_header_popovers_js',
                'admin_custom_select_js',
                'admin_table_export_js',
                'admin_upload_fields_js',
                'admin_theme_customizer_js',
                'admin_js',
                'admin_tables_sortable_js',
            ];
        } else {
            $defaultStyles = ['theme_critical', 'theme_core', 'fontawesome', 'sweetalert2', 'outfit'];
            $defaultScripts = ['page_ready_js', 'sweetalert2_js', 'htmx', 'htmx_ext_head', 'htmx_ext_preload', 'asset_manager_js', 'theme_app_js', 'theme_header_js', 'theme_mobile_bar_js', 'theme_customizer_js'];
        }

        foreach ($defaultStyles as $handle) {
            $enqueue($handle);
        }

        foreach ($defaultScripts as $handle) {
            $enqueue($handle);
        }

        if ($hasRegistry) {
            ThemeAssetRegistry::sync($registry, $enqueuedStyles, $enqueuedScripts, $scope, $enqueue);
        }

        foreach ($customStyles as $handle) {
            $enqueue($handle);
        }

        foreach ($customScripts as $handle) {
            $enqueue($handle);
        }
    }
}
