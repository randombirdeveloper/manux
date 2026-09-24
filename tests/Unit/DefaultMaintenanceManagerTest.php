<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Infrastructure\Services\DefaultMaintenanceManager;
use App\Settings\SettingsSchemaManager;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;

final class DefaultMaintenanceManagerTest extends TestCase
{
    private SettingsSchemaManager $settings;
    private DefaultMaintenanceManager $manager;

    protected function setUp(): void
    {
        parent::setUp();
        $this->settings = new SettingsSchemaManager();
        $this->manager = new DefaultMaintenanceManager(null, $this->settings);
    }

    public function testMaintenanceStatusWhenDisabled(): void
    {
        $this->settings->updateSetting('maintenance_mode', '0');
        self::assertSame('off', $this->manager->getMaintenanceStatus());
        self::assertFalse($this->manager->isMaintenanceActive());
    }

    public function testMaintenanceStatusWhenScheduledInFuture(): void
    {
        $this->settings->updateSetting('maintenance_mode', '1');
        $this->settings->updateSetting('maintenance_start_at', '2030-01-01T12:00:00Z');

        $now = new DateTimeImmutable('2026-09-20T12:00:00Z', new DateTimeZone('UTC'));
        self::assertSame('scheduled', $this->manager->getMaintenanceStatus($now));
        self::assertFalse($this->manager->isMaintenanceActive($now));
    }

    public function testMaintenanceStatusWhenActiveImmediately(): void
    {
        $this->settings->updateSetting('maintenance_mode', '1');
        $this->settings->updateSetting('maintenance_start_at', '');

        $now = new DateTimeImmutable('2026-09-20T12:00:00Z', new DateTimeZone('UTC'));
        self::assertSame('active', $this->manager->getMaintenanceStatus($now));
        self::assertTrue($this->manager->isMaintenanceActive($now));
    }

    public function testMaintenanceStatusWhenStartAtInPast(): void
    {
        $this->settings->updateSetting('maintenance_mode', '1');
        $this->settings->updateSetting('maintenance_start_at', '2026-09-20T10:00:00Z');

        $now = new DateTimeImmutable('2026-09-20T12:00:00Z', new DateTimeZone('UTC'));
        self::assertSame('active', $this->manager->getMaintenanceStatus($now));
        self::assertTrue($this->manager->isMaintenanceActive($now));
    }

    public function testMaintenanceRemainsActiveWhenEstimatedEndPassed(): void
    {
        $this->settings->updateSetting('maintenance_mode', '1');
        $this->settings->updateSetting('maintenance_start_at', '2026-09-20T08:00:00Z');
        $this->settings->updateSetting('maintenance_estimated_end_at', '2026-09-20T10:00:00Z');

        $now = new DateTimeImmutable('2026-09-20T12:00:00Z', new DateTimeZone('UTC'));
        self::assertSame('active', $this->manager->getMaintenanceStatus($now));
        self::assertTrue($this->manager->isMaintenanceActive($now));
    }

    public function testMaintenanceMessageFallback(): void
    {
        $this->settings->updateSetting('maintenance_message', 'Custom notice message');
        self::assertSame('Custom notice message', $this->manager->getMaintenanceMessage());

        $this->settings->updateSetting('maintenance_message', '');
        $this->settings->updateSetting('maintenance_mode_reason', 'Fallback reason');
        self::assertSame('Fallback reason', $this->manager->getMaintenanceMessage());
    }

    public function testIpWhitelisting(): void
    {
        $this->settings->updateSetting('maintenance_allowed_ips', "127.0.0.1, 192.168.1.50\n10.0.0.1");

        self::assertTrue($this->manager->isIpAllowed('127.0.0.1'));
        self::assertTrue($this->manager->isIpAllowed('192.168.1.50'));
        self::assertTrue($this->manager->isIpAllowed('10.0.0.1'));
        self::assertFalse($this->manager->isIpAllowed('192.168.1.99'));
        self::assertFalse($this->manager->isIpAllowed(''));
    }

    public function testUpdateMaintenanceConfig(): void
    {
        $this->manager->updateMaintenanceConfig([
            'mode' => true,
            'title' => 'Scheduled Upgrades',
            'message' => 'Upgrading database servers',
            'allowed_ips' => '127.0.0.1',
            'start_at' => '2026-09-20T12:00:00Z',
            'estimated_end_at' => '2026-09-20T14:00:00Z',
            'overlay_opacity' => 0.75,
            'animation_speed' => 'fast',
            'sakura_enabled' => false,
        ]);

        $config = $this->manager->getMaintenanceConfig();
        self::assertTrue($config['mode']);
        self::assertSame('Scheduled Upgrades', $config['title']);
        self::assertSame('Upgrading database servers', $config['message']);
        self::assertSame('127.0.0.1', $config['allowed_ips']);
        self::assertSame(0.75, $config['overlay_opacity']);
        self::assertSame('fast', $config['animation_speed']);
        self::assertFalse($config['sakura_enabled']);
    }

    public function testPostersManagement(): void
    {
        $posters = $this->manager->getPosters();
        self::assertIsArray($posters);

        $this->manager->resetPosters();
        $resetPosters = $this->manager->getPosters();
        self::assertIsArray($resetPosters);
    }
}
