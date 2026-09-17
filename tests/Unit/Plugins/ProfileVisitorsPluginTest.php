<?php

declare(strict_types=1);

namespace Tests\Unit\Plugins;

use App\Domain\Entities\UserPrivacySetting;
use App\Domain\Repositories\ProfileVisitorRepositoryInterface;
use App\Domain\Repositories\UserPrivacySettingRepositoryInterface;
use App\Plugins\ProfileVisitorsPlugin\Services\ProfileVisitorService;
use App\Settings\SettingsSchemaManager;
use PHPUnit\Framework\TestCase;

final class ProfileVisitorsPluginTest extends TestCase
{
    private ProfileVisitorRepositoryInterface $visitorRepo;
    private UserPrivacySettingRepositoryInterface $privacyRepo;
    private SettingsSchemaManager $settings;

    protected function setUp(): void
    {
        parent::setUp();

        $this->visitorRepo = $this->createMock(ProfileVisitorRepositoryInterface::class);
        $this->privacyRepo = $this->createMock(UserPrivacySettingRepositoryInterface::class);
        $this->settings = $this->createMock(SettingsSchemaManager::class);
    }

    public function testDefaultLimitIsTwenty(): void
    {
        $this->settings->method('getSetting')->with('profile_visitor_limit', 20)->willReturn(null);

        $service = new ProfileVisitorService($this->visitorRepo, $this->privacyRepo, $this->settings);
        self::assertSame(20, $service->getVisitorLimit());
    }

    public function testLimitClampedBetweenOneAndOneHundred(): void
    {
        $this->settings->method('getSetting')->willReturnCallback(function (string $k, mixed $default) {
            return 250;
        });

        $service = new ProfileVisitorService($this->visitorRepo, $this->privacyRepo, $this->settings);
        self::assertSame(100, $service->getVisitorLimit());

        $settingsLow = $this->createMock(SettingsSchemaManager::class);
        $settingsLow->method('getSetting')->willReturn(-5);

        $serviceLow = new ProfileVisitorService($this->visitorRepo, $this->privacyRepo, $settingsLow);
        self::assertSame(1, $serviceLow->getVisitorLimit());
    }

    public function testRecordVisitSkippedWhenAccessDenied(): void
    {
        $this->visitorRepo->expects($this->never())->method('recordVisit');

        $service = new ProfileVisitorService($this->visitorRepo, $this->privacyRepo, $this->settings);
        $service->recordVisit(10, 20, false);
    }

    public function testRecordVisitSkippedForSelfOrGuest(): void
    {
        $this->visitorRepo->expects($this->never())->method('recordVisit');

        $service = new ProfileVisitorService($this->visitorRepo, $this->privacyRepo, $this->settings);
        $service->recordVisit(10, 10, true);
        $service->recordVisit(10, 0, true);
        $service->recordVisit(0, 10, true);
    }

    public function testRecordVisitSkippedWhenUserDisabledVisitorTracking(): void
    {
        $privacy = new UserPrivacySetting([
            'user_id' => 10,
            'show_profile_visitors' => 0,
        ]);
        $this->privacyRepo->method('getByUserId')->with(10)->willReturn($privacy);
        $this->visitorRepo->expects($this->never())->method('recordVisit');

        $service = new ProfileVisitorService($this->visitorRepo, $this->privacyRepo, $this->settings);
        $service->recordVisit(10, 20, true);
    }

    public function testRecordVisitExecutesSuccessfully(): void
    {
        $privacy = new UserPrivacySetting([
            'user_id' => 10,
            'show_profile_visitors' => 1,
        ]);
        $this->privacyRepo->method('getByUserId')->with(10)->willReturn($privacy);

        $this->visitorRepo->expects($this->once())
            ->method('recordVisit')
            ->with(10, 20);

        $service = new ProfileVisitorService($this->visitorRepo, $this->privacyRepo, $this->settings);
        $service->recordVisit(10, 20, true);
    }

    public function testGetVisitorsRespectsPrivacyAndLimit(): void
    {
        $this->settings->method('getSetting')->willReturn(15);

        $privacy = new UserPrivacySetting([
            'user_id' => 10,
            'show_profile_visitors' => 1,
        ]);
        $this->privacyRepo->method('getByUserId')->with(10)->willReturn($privacy);

        $dummyVisitors = [
            ['user_id' => 5, 'visited_at' => '2026-09-14 10:00:00'],
            ['user_id' => 6, 'visited_at' => '2026-09-14 09:30:00'],
        ];

        $this->visitorRepo->method('getRecentVisitors')
            ->with(10, 15)
            ->willReturn($dummyVisitors);

        $service = new ProfileVisitorService($this->visitorRepo, $this->privacyRepo, $this->settings);
        $visitors = $service->getVisitors(10);

        self::assertCount(2, $visitors);
        self::assertSame($dummyVisitors, $visitors);
    }

    public function testGetVisitorsReturnsEmptyWhenTrackingDisabled(): void
    {
        $privacy = new UserPrivacySetting([
            'user_id' => 10,
            'show_profile_visitors' => 0,
        ]);
        $this->privacyRepo->method('getByUserId')->with(10)->willReturn($privacy);
        $this->visitorRepo->expects($this->never())->method('getRecentVisitors');

        $service = new ProfileVisitorService($this->visitorRepo, $this->privacyRepo, $this->settings);
        $visitors = $service->getVisitors(10);

        self::assertEmpty($visitors);
    }
}
