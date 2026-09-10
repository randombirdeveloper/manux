<?php

declare(strict_types=1);

namespace Tests\Unit\Plugins\ForumOverview;

use App\Plugins\ForumOverviewPlugin\Infrastructure\Services\DefaultOverviewAvatarProvider;
use App\View\SlotRegistry;
use PHPUnit\Framework\TestCase;

final class OverviewAvatarProviderTest extends TestCase
{
    private array $backupSlots = [];

    protected function setUp(): void
    {
        $this->backupSlots = SlotRegistry::getSlots();
        SlotRegistry::unregister('user.avatar');
    }

    protected function tearDown(): void
    {
        SlotRegistry::clear();
        foreach ($this->backupSlots as $name => $priorities) {
            foreach ($priorities as $priority => $items) {
                foreach ($items as $item) {
                    SlotRegistry::register(
                        $name,
                        $item['handler'],
                        (int)$priority,
                        is_array($item['props'] ?? null) ? $item['props'] : [],
                        isset($item['owner']) && is_string($item['owner']) ? $item['owner'] : null
                    );
                }
            }
        }
    }

    public function testInitialsAvatarGeneratedWhenNoPhoto(): void
    {
        $provider = new DefaultOverviewAvatarProvider();
        $html = $provider->getAvatar(1, 'Alice Smith', 'sm');

        self::assertStringContainsString('AS', $html);
        self::assertStringContainsString('title=\'Alice Smith\'', $html);
        self::assertStringContainsString('overview-avatar--sm', $html);
        self::assertStringNotContainsString('linear-gradient', $html);
    }

    public function testPhotoUrlRendersImageTag(): void
    {
        $provider = new DefaultOverviewAvatarProvider();
        $html = $provider->getAvatar(1, 'Bob', 'md', 'https://example.com/bob.jpg');

        self::assertStringContainsString('<img', $html);
        self::assertStringContainsString('src=\'https://example.com/bob.jpg\'', $html);
        self::assertStringContainsString('alt=\'Bob\'', $html);
        self::assertStringContainsString('overview-avatar--md', $html);
    }

    public function testDifferentSizes(): void
    {
        $provider = new DefaultOverviewAvatarProvider();

        $xs = $provider->getAvatar(1, 'Charlie', 'xs');
        self::assertStringContainsString('overview-avatar--xs', $xs);

        $sm = $provider->getAvatar(1, 'Charlie', 'sm');
        self::assertStringContainsString('overview-avatar--sm', $sm);

        $md = $provider->getAvatar(1, 'Charlie', 'md');
        self::assertStringContainsString('overview-avatar--md', $md);

        $lg = $provider->getAvatar(1, 'Charlie', 'lg');
        self::assertStringContainsString('overview-avatar--lg', $lg);
    }

    public function testUnicodeAndSingleWordInitials(): void
    {
        $provider = new DefaultOverviewAvatarProvider();

        self::assertStringContainsString('ÇÖ', $provider->getAvatar(1, 'Çağrı Öz'));
        self::assertStringContainsString('ŞE', $provider->getAvatar(2, 'şeyma'));
        self::assertStringContainsString('Ö', $provider->getAvatar(3, 'Ö'));
        self::assertStringContainsString('İB', $provider->getAvatar(4, 'ibrahim'));
        self::assertStringContainsString('IŞ', $provider->getAvatar(5, 'ışık'));
        self::assertStringContainsString('İY', $provider->getAvatar(6, 'İlker Yılmaz'));
        self::assertStringContainsString('AY', $provider->getAvatar(7, 'Ahmet Can Yılmaz'));
        self::assertStringContainsString('SY', $provider->getAvatar(8, 'syrox'));
    }

    public function testEmptyNameUsesTranslatedFallback(): void
    {
        $provider = new DefaultOverviewAvatarProvider();
        $html = $provider->getAvatar(1, '');

        self::assertStringContainsString('overview-avatar', $html);
        self::assertStringNotContainsString('title=\'\'', $html);
    }

    public function testXssEscapingInUsername(): void
    {
        $provider = new DefaultOverviewAvatarProvider();
        $xss = '<script>alert("xss")</script>';

        $initialsHtml = $provider->getAvatar(1, $xss);
        self::assertStringNotContainsString('<script>', $initialsHtml);

        $imgHtml = $provider->getAvatar(1, $xss, 'sm', 'https://example.com/pic.png');
        self::assertStringNotContainsString('<script>', $imgHtml);
        self::assertStringContainsString('&lt;script&gt;', $imgHtml);
    }

    public function testSlotRegistryIntegration(): void
    {
        $provider = new DefaultOverviewAvatarProvider();

        SlotRegistry::register('user.avatar', function (array $context) {
            return "<div class='custom-avatar-frame'>{$context['username']}</div>";
        }, 10, [], 'test_avatar');

        $html = $provider->getAvatar(1, 'Daisy', 'sm', 'https://example.com/daisy.jpg');
        self::assertStringContainsString('custom-avatar-frame', $html);
        self::assertStringContainsString('Daisy', $html);
    }

    public function testDeterministicPaletteAssignment(): void
    {
        $provider = new DefaultOverviewAvatarProvider();
        $avatar1 = $provider->getAvatar(1, 'User One', 'sm');
        $avatar2 = $provider->getAvatar(2, 'User Two', 'sm');

        self::assertMatchesRegularExpression('/overview-avatar--palette-[1-6]/', $avatar1);
        self::assertMatchesRegularExpression('/overview-avatar--palette-[1-6]/', $avatar2);
        self::assertStringContainsString('overview-avatar--palette-2', $avatar1);
        self::assertStringContainsString('overview-avatar--palette-3', $avatar2);
    }
}
