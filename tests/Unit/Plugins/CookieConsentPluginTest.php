<?php

declare(strict_types=1);

namespace Tests\Unit\Plugins;

use App\Core\Container;
use App\Events\Hook;
use App\Plugins\CookieConsentPlugin\CookieConsentPlugin;
use App\Plugins\CookieConsentPlugin\Domain\ConsentRecord;
use App\Plugins\CookieConsentPlugin\Domain\CookieConsentRepositoryInterface;
use App\Plugins\CookieConsentPlugin\Services\CookieConsentService;
use App\View\Theme\ThemeHookEngine;
use PHPUnit\Framework\TestCase;

final class CookieConsentPluginTest extends TestCase
{
    private CookieConsentRepositoryInterface $fakeRepo;
    private CookieConsentService $service;

    protected function setUp(): void
    {
        parent::setUp();
        Hook::clearHooks();
        ThemeHookEngine::getInstance()->clear();

        $this->fakeRepo = new class () implements CookieConsentRepositoryInterface {
            private array $settings = [];
            private array $logs = [];

            public function getSettings(string $tenantId = 'default'): array
            {
                return $this->settings[$tenantId] ?? [];
            }

            public function saveSettings(array $settings, string $tenantId = 'default'): void
            {
                $this->settings[$tenantId] = array_merge($this->settings[$tenantId] ?? [], $settings);
            }

            public function logConsent(ConsentRecord $record): ConsentRecord
            {
                $record->id = count($this->logs) + 1;
                $this->logs[] = $record;
                return $record;
            }

            public function findRecentLogs(string $tenantId = 'default', int $limit = 50, int $offset = 0): array
            {
                return $this->logs;
            }

            public function getConsentStats(string $tenantId = 'default'): array
            {
                return [
                    'total' => count($this->logs),
                    'accept_all' => 0,
                    'reject_optional' => 0,
                    'custom' => 0,
                    'functional_enabled' => 0,
                    'analytics_enabled' => 0,
                    'marketing_enabled' => 0,
                ];
            }

            public function purgeLogs(string $tenantId = 'default'): bool
            {
                $this->logs = [];
                return true;
            }
        };

        $this->service = new CookieConsentService($this->fakeRepo);
    }

    protected function tearDown(): void
    {
        $plugin = new CookieConsentPlugin();
        $plugin->detach();
        Hook::clearHooks();
        ThemeHookEngine::getInstance()->clear();
        parent::tearDown();
    }

    public function testDefaultSettingsAndCategoriesExist(): void
    {
        $settings = $this->service->getSettings('default');
        self::assertSame('1', $settings['banner_enabled']);
        self::assertSame('bottom_bar', $settings['banner_position']);
        self::assertSame('advanced', $settings['consent_mode']);
        self::assertSame('1.0', $settings['policy_version']);

        $categories = $this->service->getCategories();
        self::assertArrayHasKey('necessary', $categories);
        self::assertArrayHasKey('functional', $categories);
        self::assertArrayHasKey('analytics', $categories);
        self::assertArrayHasKey('marketing', $categories);
        self::assertTrue($categories['necessary']['required']);
        self::assertFalse($categories['analytics']['required']);
    }

    public function testCookieInventoryAndThirdPartyProvidersArePopulated(): void
    {
        $inventory = $this->service->getCookieInventory();
        self::assertNotEmpty($inventory);

        $providers = $this->service->getThirdPartyProviders();
        self::assertNotEmpty($providers);
        $providerIds = array_column($providers, 'id');
        self::assertContains('youtube', $providerIds);
        self::assertContains('twitter', $providerIds);
        self::assertContains('reddit', $providerIds);
    }

    public function testRecordConsentModes(): void
    {
        $acceptAll = $this->service->recordConsent(['mode' => 'accept_all'], 'default', 7, '127.0.0.1', 'PHPUnit');
        self::assertTrue($acceptAll['necessary']);
        self::assertTrue($acceptAll['functional']);
        self::assertTrue($acceptAll['analytics']);
        self::assertTrue($acceptAll['marketing']);
        self::assertSame('accept_all', $acceptAll['mode']);

        $rejectOptional = $this->service->recordConsent(['mode' => 'reject_optional'], 'default', null, '127.0.0.1', 'PHPUnit');
        self::assertTrue($rejectOptional['necessary']);
        self::assertFalse($rejectOptional['functional']);
        self::assertFalse($rejectOptional['analytics']);
        self::assertFalse($rejectOptional['marketing']);
        self::assertSame('reject_optional', $rejectOptional['mode']);

        $custom = $this->service->recordConsent([
            'mode' => 'custom',
            'functional' => true,
            'analytics' => false,
            'marketing' => true,
        ], 'default', null, '127.0.0.1', 'PHPUnit');
        self::assertTrue($custom['necessary']);
        self::assertTrue($custom['functional']);
        self::assertFalse($custom['analytics']);
        self::assertTrue($custom['marketing']);
        self::assertSame('custom', $custom['mode']);
    }

    public function testParseConsentCookieValidatesVersion(): void
    {
        $raw = rawurlencode((string)json_encode([
            'token' => 'abc123token',
            'version' => '1.0',
            'necessary' => true,
            'functional' => true,
            'analytics' => false,
            'marketing' => false,
            'mode' => 'custom',
            'updated_at' => '2026-10-18T10:00:00Z',
        ]));

        $parsed = $this->service->parseConsentCookie($raw, '1.0');
        self::assertNotNull($parsed);
        self::assertSame('abc123token', $parsed['token']);
        self::assertTrue($parsed['functional']);
        self::assertFalse($parsed['analytics']);

        $outdated = $this->service->parseConsentCookie($raw, '2.0');
        self::assertNull($outdated);
    }

    public function testPluginLifecycleAndFooterNavigationFilter(): void
    {
        $plugin = new CookieConsentPlugin();
        $container = new Container();
        $container->instance(CookieConsentRepositoryInterface::class, $this->fakeRepo);
        $container->instance(CookieConsentService::class, $this->service);
        $plugin->register($container);
        $plugin->boot($container);

        self::assertTrue(CookieConsentPlugin::isAttached());
        self::assertSame('cookie_consent', $plugin->getSlug());
        self::assertSame('admin.cookie_consent.index', $plugin->getSettingsRouteName());

        $headHtml = ThemeHookEngine::getInstance()->renderHook('cookie_consent_head');
        self::assertStringContainsString('/assets/plugins/kvkk-compliance/css/kvkk-manager.css', $headHtml);
        self::assertStringContainsString('/assets/plugins/kvkk-compliance/js/kvkk-manager.js', $headHtml);

        $sections = [
            'explore' => [
                'key' => 'explore',
                'links' => [],
            ],
        ];
        $filtered = Hook::applyFilters('forum.navigation.footer', $sections, ['locale' => 'tr']);
        $keys = array_column($filtered['explore']['links'], 'key');
        self::assertContains('kvkk', $keys);
        self::assertContains('cookies', $keys);

        $plugin->detach();
        self::assertFalse(CookieConsentPlugin::isAttached());
        self::assertSame('', ThemeHookEngine::getInstance()->renderHook('cookie_consent_head'));
    }
}
