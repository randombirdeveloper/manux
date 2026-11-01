<?php

declare(strict_types=1);

namespace App\Plugins\CookieConsentPlugin;

use App\Core\Features\FeatureManifest;
use App\Core\Features\FeatureProviderInterface;
use App\Core\Features\FeatureType;
use App\Core\I18n\TranslationSource;
use App\Core\Path;
use App\Core\Routing\RouteFileLoader;
use App\Core\Routing\RouteScope;
use App\Core\View\ViewSource;
use App\Database\Connection;
use App\Events\Hook;
use App\Plugins\CookieConsentPlugin\Controllers\AdminCookieConsentController;
use App\Plugins\CookieConsentPlugin\Controllers\CookieConsentApiController;
use App\Plugins\CookieConsentPlugin\Controllers\CookieConsentPublicController;
use App\Plugins\CookieConsentPlugin\Domain\CookieConsentRepositoryInterface;
use App\Plugins\CookieConsentPlugin\Infrastructure\Migrations\CreateCookieConsentTables;
use App\Plugins\CookieConsentPlugin\Infrastructure\Persistence\PdoCookieConsentRepository;
use App\Plugins\CookieConsentPlugin\Services\CookieConsentService;
use App\Domain\Enums\AdminNavGroup;
use App\Domain\Enums\SystemCapability;
use App\Navigation\AdminNavItem;
use App\Navigation\AdminNavigationRegistry;
use App\View\TemplateEngine;
use App\View\Theme\ThemeHookEngine;
use Framework\Contracts\Extension\ExtensionConfigSchemaInterface;
use Framework\Contracts\Extension\MenuContributorInterface;
use Framework\Contracts\Extension\MigrationContributorInterface;
use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;

final class CookieConsentPluginServiceProvider implements FeatureProviderInterface, MigrationContributorInterface, ExtensionConfigSchemaInterface, MenuContributorInterface
{
    public function menuItems(): iterable
    {
        return [
            new AdminNavItem(
                key: 'cookie_consent',
                routeName: 'admin.cookie_consent.index',
                labelKey: 'cookie_consent.admin_title',
                iconClass: 'fa-cookie-bite',
                group: AdminNavGroup::SYSTEM,
                order: 40,
                permission: SystemCapability::SETTINGS_VIEW->value,
                extensionNamespace: 'cookie_consent',
                parentKey: 'settings_group',
            ),
        ];
    }
    public function migrations(): array
    {
        return [
            CreateCookieConsentTables::class,
        ];
    }

    public function getConfigSchema(): array
    {
        return [
            'banner_position' => [
                'type' => 'select',
                'label' => 'cookie_consent.config_banner_position',
                'options' => ['bottom_bar', 'bottom_left', 'bottom_right'],
                'default' => 'bottom_bar',
            ],
            'consent_mode' => [
                'type' => 'select',
                'label' => 'cookie_consent.config_consent_mode',
                'options' => ['advanced', 'simple'],
                'default' => 'advanced',
            ],
            'cookie_expiry_days' => [
                'type' => 'number',
                'label' => 'cookie_consent.config_expiry_days',
                'default' => 365,
            ],
        ];
    }

    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('cookie_consent', FeatureType::PLUGIN, self::class, 118);
    }

    public function register(RegistrationContext $context): void
    {
        $context->singleton(CookieConsentRepositoryInterface::class, function () use ($context) {
            $conn = $context->has(Connection::class) ? $context->get(Connection::class) : null;
            return new PdoCookieConsentRepository($conn);
        });

        $context->singleton(CookieConsentService::class, function () use ($context) {
            return new CookieConsentService($context->get(CookieConsentRepositoryInterface::class));
        });

        $context->singleton(AdminCookieConsentController::class, function () use ($context) {
            return new AdminCookieConsentController(
                $context->get(CookieConsentRepositoryInterface::class),
                $context->get(CookieConsentService::class),
                $context->has(TemplateEngine::class) ? $context->get(TemplateEngine::class) : null
            );
        });

        $context->singleton(CookieConsentPublicController::class, function () use ($context) {
            return new CookieConsentPublicController(
                $context->get(CookieConsentService::class),
                $context->has(TemplateEngine::class) ? $context->get(TemplateEngine::class) : null
            );
        });

        $context->singleton(CookieConsentApiController::class, function () use ($context) {
            return new CookieConsentApiController(
                $context->get(CookieConsentService::class)
            );
        });
    }

    public function boot(RuntimeContext $context): void
    {
        CookieConsentPlugin::setAttached(true);
        foreach ($this->menuItems() as $item) {
            AdminNavigationRegistry::getDefaultInstance()->register($item);
        }

        ThemeHookEngine::getInstance()->addHook('cookie_consent_head', function (): string {
            if (!CookieConsentPlugin::isAttached()) {
                return '';
            }
            return \App\Core\FileLoader::capture('plugin.cookie_consent.partials/head_assets');
        });

        ThemeHookEngine::getInstance()->addHook('cookie_consent_footer_action', function () use ($context): string {
            if (!CookieConsentPlugin::isAttached()) {
                return '';
            }
            try {
                $engine = $context->has(TemplateEngine::class) ? $context->get(TemplateEngine::class) : new TemplateEngine();
                return $engine->render('plugin.cookie_consent::partials/footer_trigger', [], null);
            } catch (\Throwable) {
                return '';
            }
        });

        ThemeHookEngine::getInstance()->addHook('cookie_consent_banner', function () use ($context): string {
            if (!CookieConsentPlugin::isAttached()) {
                return '';
            }
            try {
                $service = $context->has(CookieConsentService::class)
                    ? $context->get(CookieConsentService::class)
                    : new CookieConsentService(new PdoCookieConsentRepository());
                $tenantId = (string)($_SESSION['tenant_id'] ?? 'default');
                $settings = $service->getSettings($tenantId);
                if (($settings['banner_enabled'] ?? '1') !== '1') {
                    return '';
                }

                $rawCookie = isset($_COOKIE[CookieConsentService::COOKIE_NAME])
                    ? (string)$_COOKIE[CookieConsentService::COOKIE_NAME]
                    : null;
                $currentConsent = $service->parseConsentCookie($rawCookie, (string)$settings['policy_version']);

                $engine = $context->has(TemplateEngine::class) ? $context->get(TemplateEngine::class) : new TemplateEngine();
                return $engine->render('plugin.cookie_consent::partials/banner_and_modal', [
                    'settings' => $settings,
                    'categories' => $service->getCategories(),
                    'inventory' => $service->getCookieInventory(),
                    'thirdPartyProviders' => $service->getThirdPartyProviders(),
                    'currentConsent' => $currentConsent,
                    'hasValidConsent' => $currentConsent !== null,
                ], null);
            } catch (\Throwable) {
                return '';
            }
        });

        Hook::addFilter('forum.navigation.footer', function (array $sections, array $ctx = []): array {
            if (!CookieConsentPlugin::isAttached() || !isset($sections['explore']['links'])) {
                return $sections;
            }
            $locale = (string)($ctx['locale'] ?? (function_exists('current_locale') ? current_locale() : 'tr'));
            $kvkkUrl = function_exists('route') ? route('legal.kvkk', [], $locale) : '/legal/kvkk';
            $cookiesUrl = function_exists('route') ? route('legal.cookies', [], $locale) : '/legal/cookies';

            $sections['explore']['links'][] = [
                'key' => 'kvkk',
                'label_key' => 'cookie_consent.footer_kvkk_link',
                'url' => $kvkkUrl,
                'icon' => 'fa-file-shield',
            ];
            $sections['explore']['links'][] = [
                'key' => 'cookies',
                'label_key' => 'cookie_consent.footer_cookies_link',
                'url' => $cookiesUrl,
                'icon' => 'fa-cookie-bite',
            ];

            return $sections;
        }, 20, 'cookie_consent');
    }

    public function routes(): array
    {
        return array_merge(
            RouteFileLoader::load(Path::plugin('CookieConsentPlugin', 'Infrastructure/Http/Routes/web.php'), RouteScope::WEB, 'cookie_consent'),
            RouteFileLoader::load(Path::plugin('CookieConsentPlugin', 'Infrastructure/Http/Routes/api.php'), RouteScope::API, 'cookie_consent')
        );
    }

    public function translations(): array
    {
        return \App\Core\I18n\TranslationSourceRegistry::discoverDirectorySources('cookie_consent', Path::plugin('CookieConsentPlugin', 'Resources/lang'));
    }

    public function middlewares(): array
    {
        return [];
    }

    public function views(): array
    {
        $viewDir = Path::plugin('CookieConsentPlugin', 'Resources/views');
        if (is_dir($viewDir)) {
            return [
                new ViewSource('cookie_consent', 'plugin.cookie_consent', $viewDir, [
                    'admin/index',
                    'partials/banner_and_modal',
                    'partials/footer_trigger',
                    'partials/legal_nav',
                    'partials/head_assets',
                    'public/kvkk',
                    'public/cookies',
                    'public/privacy',
                    'public/terms',
                ]),
            ];
        }

        return [];
    }
}
