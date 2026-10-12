<?php

declare(strict_types=1);

namespace Tests\Unit\Plugins;

use App\Core\Container;
use App\Plugins\DataSaverPlugin\DataSaverPlugin;
use App\View\Theme\ThemeHookEngine;
use PHPUnit\Framework\TestCase;

final class DataSaverPluginTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $engine = ThemeHookEngine::getInstance();
        $engine->clear();
    }

    protected function tearDown(): void
    {
        $plugin = new DataSaverPlugin();
        $plugin->detach();
        $engine = ThemeHookEngine::getInstance();
        $engine->clear();
        parent::tearDown();
    }

    public function testMetadata(): void
    {
        $plugin = new DataSaverPlugin();

        self::assertSame('data_saver', $plugin->getSlug());
        self::assertSame('1.1.0', $plugin->getVersion());
        self::assertNotEmpty($plugin->getName());
        self::assertNotEmpty($plugin->getAuthor());
        self::assertNotEmpty($plugin->getDescription());
        self::assertSame([], $plugin->getMigrations());
    }

    public function testPluginLifecycleAndHooks(): void
    {
        $container = new Container();
        $plugin = new DataSaverPlugin();
        $plugin->register($container);
        $plugin->boot($container);

        self::assertTrue(DataSaverPlugin::isAttached());

        $engine = ThemeHookEngine::getInstance();
        $headScript = (string)$engine->renderHook('data_saver_head');
        self::assertTrue(str_contains($headScript, 'data-saver'));
        if (str_contains($headScript, '/build/')) {
            self::assertStringContainsString('type="module"', $headScript);
        }

        $fakeThread = (object)['id' => 42, 'title' => 'Test Thread'];
        $offlineBtn = $engine->renderHook('thread_actions_offline', $fakeThread);
        self::assertStringContainsString('btn-save-offline-thread', $offlineBtn);
        self::assertStringContainsString('data-thread-id="42"', $offlineBtn);

        $plugin->detach();
        self::assertFalse(DataSaverPlugin::isAttached());

        $headScriptAfterDetach = $engine->renderHook('site_head_meta');
        self::assertSame('', $headScriptAfterDetach);

        $offlineBtnAfterDetach = $engine->renderHook('thread_actions_offline', $fakeThread);
        self::assertSame('', $offlineBtnAfterDetach);
    }

    public function testThreadActionsOfflineHookWithInvalidThread(): void
    {
        DataSaverPlugin::bootPlugin();
        $engine = ThemeHookEngine::getInstance();

        self::assertSame('', $engine->renderHook('thread_actions_offline', null));
        self::assertSame('', $engine->renderHook('thread_actions_offline', 'not an object'));
        self::assertSame('', $engine->renderHook('thread_actions_offline', (object)[]));
    }
}
