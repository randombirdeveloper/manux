<?php

declare(strict_types=1);

namespace Tests\Unit\Plugins;

use App\Domain\Entities\SystemSetting;
use App\Infrastructure\Services\DefaultWebPushManager;
use PHPUnit\Framework\TestCase;
use Tests\Support\FakeEntityStore;

final class PwaModeConfigTest extends TestCase
{
    public function testInstallOnlyModeGeneratesLightweightServiceWorkerWithoutFetchInterception(): void
    {
        $store = new FakeEntityStore();
        $setting = new SystemSetting();
        $setting->key_name = 'pwa_mode';
        $setting->value_text = 'install_only';
        $store->save($setting);

        $manager = new DefaultWebPushManager($store);
        $script = $manager->getServiceWorkerScript();

        self::assertStringContainsString("self.addEventListener('install'", $script);
        self::assertStringContainsString("self.addEventListener('push'", $script);
        self::assertStringNotContainsString("self.addEventListener('fetch'", $script);
        self::assertStringNotContainsString('caches.match', $script);
    }

    public function testOfflineModeGeneratesFullOfflineServiceWorkerWithCache(): void
    {
        $store = new FakeEntityStore();
        $setting = new SystemSetting();
        $setting->key_name = 'pwa_mode';
        $setting->value_text = 'offline';
        $store->save($setting);

        $manager = new DefaultWebPushManager($store);
        $script = $manager->getServiceWorkerScript();

        self::assertStringContainsString("self.addEventListener('install'", $script);
        self::assertStringContainsString("self.addEventListener('fetch'", $script);
        self::assertStringContainsString('caches.match', $script);
        self::assertStringContainsString('APP_SHELL', $script);
    }
}
