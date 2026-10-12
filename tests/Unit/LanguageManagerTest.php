<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\I18n\LanguageManager;

final class LanguageManagerTest extends TestCase
{
    protected function tearDown(): void
    {
        LanguageManager::resetInstance();
        $_SESSION = [];
        $_COOKIE = [];
        $_GET = [];
        parent::tearDown();
    }

    public function testGetLanguagesReturnsRegisteredLanguages(): void
    {
        $manager = LanguageManager::getInstance();
        $languages = $manager->getLanguages('tr');

        self::assertArrayHasKey('tr', $languages);
        self::assertArrayHasKey('en', $languages);
        self::assertArrayHasKey('de', $languages);

        self::assertTrue($languages['tr']['is_active']);
        self::assertFalse($languages['en']['is_active']);

        self::assertSame('tr', $languages['tr']['code']);
        self::assertSame('TR', $languages['tr']['label']);
        self::assertSame('Türkçe', $languages['tr']['name']);
        self::assertNotEmpty($languages['tr']['flag']);
        self::assertStringContainsString('lang=tr', $languages['tr']['url']);
    }

    public function testGetSupportedLocales(): void
    {
        $manager = LanguageManager::getInstance();
        $locales = $manager->getSupportedLocales();

        self::assertContains('tr', $locales);
        self::assertContains('en', $locales);
        self::assertContains('de', $locales);
    }

    public function testDynamicLanguageRegistration(): void
    {
        $manager = LanguageManager::getInstance();
        $manager->registerLanguage('fr', [
            'label' => 'FR',
            'name' => 'Français',
            'country' => 'fr',
        ]);

        $languages = $manager->getLanguages('fr');
        self::assertArrayHasKey('fr', $languages);
        self::assertSame('Français', $languages['fr']['name']);
        self::assertSame('FR', $languages['fr']['label']);
        self::assertTrue($languages['fr']['is_active']);
        self::assertStringContainsString('lang=fr', $languages['fr']['url']);
    }

    public function testGlobalHelpers(): void
    {
        $languages = supported_languages('en');
        self::assertIsArray($languages);
        self::assertArrayHasKey('en', $languages);
        self::assertTrue($languages['en']['is_active']);

        $url = language_switch_url('de');
        self::assertStringContainsString('lang=de', $url);
    }

    public function testSwitchUrlFallsBackWhenRouteParametersAreMissing(): void
    {
        $manager = LanguageManager::getInstance();
        $url = $manager->getSwitchUrl('de', null, 'categories.show', []);

        self::assertStringNotContainsString('{slug}', $url);
        self::assertStringNotContainsString('%7Bslug%7D', $url);
        self::assertStringContainsString('lang=de', $url);
    }

    public function testSwitchUrlPopulatesValidRouteParameters(): void
    {
        $manager = LanguageManager::getInstance();
        $url = $manager->getSwitchUrl('de', null, 'categories.show', ['slug' => 'gaming']);

        self::assertStringNotContainsString('{slug}', $url);
        self::assertStringContainsString('gaming', $url);
        self::assertStringContainsString('lang=de', $url);
    }

    public function testSwitchUrlIncludesLanguageParamOnNamedRoutes(): void
    {
        $manager = LanguageManager::getInstance();
        $urlHome = $manager->getSwitchUrl('en', null, 'forum.index', []);
        self::assertStringContainsString('lang=en', $urlHome);

        $urlDe = $manager->getSwitchUrl('de', null, 'forum.index', []);
        self::assertStringContainsString('lang=de', $urlDe);
    }

    public function testSwitchUrlPreservesExistingQueryParams(): void
    {
        $manager = LanguageManager::getInstance();
        $url = $manager->getSwitchUrl('en', '?sort=popular&page=2', 'forum.index', []);
        self::assertStringContainsString('lang=en', $url);
        self::assertStringContainsString('sort=popular', $url);
        self::assertStringContainsString('page=2', $url);
    }
}
