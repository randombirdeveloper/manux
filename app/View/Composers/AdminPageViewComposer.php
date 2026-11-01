<?php

declare(strict_types=1);

namespace App\View\Composers;

use App\Application\Admin\Theme\AdminLoginAppearanceConfig;
use App\Application\Admin\Theme\AdminLoginAppearanceService;
use App\Core\Config;
use App\Core\Container;
use App\Core\Path;
use App\Domain\Enums\RoleBadgePreset;
use App\Domain\Enums\RouteScope;
use App\Domain\Enums\ThreadPrefixIcon;
use App\Domain\ValueObjects\RoleBadgeDesign;
use App\Form\FormBuilder;
use App\Navigation\MybbHeaderBuilder;
use App\Navigation\SidebarBuilder;
use App\Settings\SettingsSchemaManager;
use App\View\Theme\StyleLoader;
use App\View\ThemeManager;

final class AdminPageViewComposer
{
    public static function compose(string $key, array $data): array
    {
        return match ($key) {
            'admin/login/index', 'admin/login/forgot_password', 'admin/login/already_logged_in' => self::composeAdminLogin($data),
            'admin/partials/sidebar' => self::composeAdminSidebar($data),
            'admin/partials/mybb-header' => self::composeAdminMybbHeader($data),
            'admin/partials/head' => self::composeAdminHead($data),
            'admin/errors/404', 'admin/errors/403' => self::composeAdminError404($data),
            'admin/roles/edit', 'admin/roles/partials/badge_designer' => self::composeBadgeDesigner($data),
            'admin/settings/index' => self::composeAdminSettings($data),
            'admin/themes/login_appearance' => self::composeLoginAppearance($data),
            default => $data,
        };
    }

    private static function composeAdminLogin(array $data): array
    {
        $themeManager = ($data['themeManager'] ?? null) instanceof ThemeManager ? $data['themeManager'] : new ThemeManager();
        $data['themeManager'] = $themeManager;
        $data['headPartial'] = $themeManager->resolveTemplate('admin/partials/head');
        $data['posterWallPartial'] = $themeManager->resolveTemplate('admin/partials/admin_login_poster_wall');
        $data['appearanceMenuPartial'] = $themeManager->resolveTemplate('admin/partials/admin_login_appearance_menu');
        $data['siteName'] = (string)($data['siteName'] ?? Config::get('app.name', 'Manux'));
        $data['logoSrc'] = (string)($data['logoSrc'] ?? Config::get('app.logo', ''));
        $data['currentLocale'] = (string)($data['currentLocale'] ?? (isset($_GET['lang']) ? $_GET['lang'] : ($_SESSION['locale'] ?? 'tr')));
        $appearanceService = new AdminLoginAppearanceService();
        $loginPresentation = $appearanceService->getPresentationData();
        $data['loginPresentation'] = $loginPresentation;
        $data['loginConfig'] = $loginPresentation['config'];
        $data['effectiveBgType'] = $loginPresentation['effective_bg_type'];
        $data['posterTracks'] = $loginPresentation['poster_tracks'];
        $data['sakuraEnabled'] = $loginPresentation['sakura_enabled'];
        $data['styleScope'] = 'admin_login';
        $cfg = $loginPresentation['config'];
        $accent = (string)($cfg->themeAccent ?? 'crimson');
        $safeAccent = preg_replace('/[^a-z0-9_-]/i', '', $accent) ?: 'crimson';
        $data['safeAccentClass'] = 'accent-' . $safeAccent;
        $data['opacityDecimal'] = number_format(($cfg->overlayOpacity ?? 82) / 100, 2, '.', '');
        $data['cardSurfaceClass'] = ($cfg->cardSurface ?? 'glass') === 'opaque' ? 'admin-login-card--opaque' : 'admin-login-card--glass';
        $data['cardCornerClass'] = ($cfg->cardCorners ?? 'rounded') === 'soft' ? 'admin-login-card--soft' : 'admin-login-card--rounded';
        $data['themeModeClass'] = ($cfg->themeMode ?? 'dark') === 'light' ? 'light' : 'dark';
        $data['siteDesc'] = (string)($data['siteDesc'] ?? '');
        $data['siteKeywords'] = (string)($data['siteKeywords'] ?? '');
        $data['siteAuthor'] = (string)($data['siteAuthor'] ?? '');
        $data['adminDashboardUrl'] = (string)($data['redirectUrl'] ?? route('admin.dashboard'));
        $data['loginForm'] = FormBuilder::create(route('admin.login.post'), 'POST')
            ->setSubmitLabel(__('admin.login.submit'))
            ->setSubmitClass('btn-m-action btn-m-primary admin-btn admin-btn--primary admin-login__submit')
            ->text('username', ['label' => __('admin.login.username_or_email'), 'placeholder' => __('admin.login.username_placeholder'), 'required' => true, 'icon' => 'fa-user', 'autocomplete' => 'username'])
            ->password('password', ['label' => __('admin.login.password'), 'placeholder' => __('admin.login.password_placeholder'), 'required' => true, 'icon' => 'fa-lock', 'autocomplete' => 'current-password'])
            ->checkbox('remember', ['label' => __('admin.login.remember')]);
        $data['forgotForm'] = FormBuilder::create(route('admin.password.email'), 'POST')
            ->setSubmitLabel(__('admin.login.forgot_password_submit'))
            ->setSubmitClass('btn-m-action btn-m-primary admin-btn admin-btn--primary admin-login__submit')
            ->email('email', ['label' => __('admin.login.email'), 'placeholder' => __('admin.login.email_placeholder'), 'required' => true, 'icon' => 'fa-envelope', 'autocomplete' => 'email']);
        return $data;
    }

    private static function composeAdminSidebar(array $data): array
    {
        $activeRoute = (string)($data['activeRoute'] ?? '');
        $data['sidebarHtml'] = $data['sidebarHtml'] ?? SidebarBuilder::create($activeRoute)->render();
        return $data;
    }

    private static function composeAdminMybbHeader(array $data): array
    {
        $activeRoute = (string)($data['activeRoute'] ?? '');
        $data['mybbHeaderHtml'] = $data['mybbHeaderHtml'] ?? MybbHeaderBuilder::create($activeRoute)->render();
        return $data;
    }

    private static function composeAdminHead(array $data): array
    {
        $spaAdminEnabled = $data['spaAdminEnabled'] ?? null;
        if ($spaAdminEnabled === null) {
            $container = Container::getInstance();
            $schema = $container !== null && $container->has(SettingsSchemaManager::class)
                ? $container->get(SettingsSchemaManager::class)
                : new SettingsSchemaManager();
            $spaRaw = $schema->get('performance_spa_admin', true);
            $spaAdminEnabled = $spaRaw === true || $spaRaw === 1 || $spaRaw === '1' || $spaRaw === 'true';
        }
        $effectiveScope = (string)($data['styleScope'] ?? ($data['routeScope'] ?? RouteScope::ADMIN->value));
        $styleLoader = StyleLoader::getInstance();
        $styleLoader->loadDefaults($effectiveScope);
        $data['spaAdminEnabled'] = (bool)$spaAdminEnabled;
        $data['effectiveScope'] = $effectiveScope;
        $data['styleLoader'] = $styleLoader;
        return $data;
    }

    private static function composeAdminError404(array $data): array
    {
        $themeManager = ($data['themeManager'] ?? null) instanceof ThemeManager ? $data['themeManager'] : null;
        $themeConfig = $themeManager !== null ? ($themeManager->getThemeConfig($themeManager->getActiveTheme()) ?? []) : [];
        $defaultMode = (string)($themeConfig['default_mode'] ?? 'dark');
        $defaultAccent = (string)($themeConfig['default_accent'] ?? 'crimson');
        $safeAccent = preg_replace('/[^a-z0-9_-]/i', '', $defaultAccent) ?: 'crimson';
        $data['defaultMode'] = $defaultMode;
        $data['defaultAccent'] = $defaultAccent;
        $data['safeAccentClass'] = 'accent-' . $safeAccent;
        $data['themeModeClass'] = ($defaultMode === 'light') ? 'light' : 'dark';
        $data['appName'] = (string)($data['appName'] ?? Config::get('app.name', 'Manux'));
        $data['currentLocale'] = (string)($data['currentLocale'] ?? ($_SESSION['locale'] ?? 'tr'));
        return $data;
    }

    private static function composeBadgeDesigner(array $data): array
    {
        $badgeDesign = $data['badgeDesign'] ?? null;
        if (!$badgeDesign instanceof RoleBadgeDesign) {
            $role = $data['role'] ?? null;
            $badgeDesign = ($role !== null && method_exists($role, 'getBadgeDesign'))
                ? $role->getBadgeDesign()
                : new RoleBadgeDesign();
        }
        $data['badgeDesign'] = $badgeDesign;
        $data['presets'] = RoleBadgePreset::options();
        $data['icons'] = ThreadPrefixIcon::options();
        return $data;
    }

    private static function composeAdminSettings(array $data): array
    {
        $tabs = is_array($data['tabs'] ?? null) ? $data['tabs'] : [];
        foreach ($tabs as &$tab) {
            if (!is_array($tab['sections'] ?? null)) {
                continue;
            }
            foreach ($tab['sections'] as &$section) {
                if (!is_array($section['fields'] ?? null)) {
                    continue;
                }
                foreach ($section['fields'] as $fieldKey => &$field) {
                    $fieldType = (string)($field['type'] ?? 'string');
                    $fieldVal = $field['value'] ?? $field['default'] ?? '';
                    $fieldLabel = __($field['label'] ?? $fieldKey);
                    $fieldHelp = !empty($field['description']) ? __($field['description']) : '';
                    $fieldBuilder = FormBuilder::create();
                    if ($fieldType === 'bool') {
                        $fieldBuilder->checkbox($fieldKey, [
                            'id' => 'setting-' . $fieldKey, 'label' => $fieldLabel,
                            'checked' => (bool)$fieldVal, 'help' => $fieldHelp,
                        ]);
                    } elseif ($fieldType === 'select') {
                        $selectOpts = [];
                        foreach (($field['options'] ?? []) as $optVal => $optLabel) {
                            $selectOpts[$optVal] = __((string)$optLabel);
                        }
                        $fieldBuilder->select($fieldKey, [
                            'id' => 'setting-' . $fieldKey, 'label' => $fieldLabel,
                            'value' => (string)$fieldVal, 'options' => $selectOpts, 'help' => $fieldHelp,
                        ]);
                    } elseif ($fieldType === 'textarea') {
                        $fieldBuilder->textarea($fieldKey, [
                            'id' => 'setting-' . $fieldKey, 'label' => $fieldLabel,
                            'value' => (string)$fieldVal, 'rows' => 4, 'help' => $fieldHelp,
                        ]);
                    } elseif ($fieldType === 'int') {
                        $numAttrs = [];
                        if (isset($field['min'])) {
                            $numAttrs['min'] = (string)(int)$field['min'];
                        }
                        if (isset($field['max'])) {
                            $numAttrs['max'] = (string)(int)$field['max'];
                        }
                        $fieldBuilder->number($fieldKey, [
                            'id' => 'setting-' . $fieldKey, 'label' => $fieldLabel,
                            'value' => (int)$fieldVal, 'attributes' => $numAttrs, 'help' => $fieldHelp,
                        ]);
                    } else {
                        $fieldBuilder->text($fieldKey, [
                            'id' => 'setting-' . $fieldKey, 'label' => $fieldLabel,
                            'value' => (string)$fieldVal, 'help' => $fieldHelp,
                        ]);
                    }
                    $field['rendered_html'] = $fieldBuilder->renderFieldsOnly();
                }
                unset($field);
            }
            unset($section);
        }
        unset($tab);
        $data['tabs'] = $tabs;
        return $data;
    }

    private static function composeLoginAppearance(array $data): array
    {
        $config = ($data['config'] ?? null) instanceof AdminLoginAppearanceConfig
            ? $data['config']
            : new AdminLoginAppearanceConfig();
        $data['config'] = $config;
        $data['allowedAccents'] = AdminLoginAppearanceConfig::ALLOWED_ACCENTS;
        return $data;
    }
}
