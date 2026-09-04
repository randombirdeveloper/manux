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

        self::assertStringContainsString('AL', $html);
        self::assertStringContainsString('title=\'Alice Smith\'', $html);
        self::assertStringContainsString('linear-gradient', $html);
        self::assertStringContainsString('w-8 h-8', $html);
    }

    public function testPhotoUrlRendersImageTag(): void
    {
        $provider = new DefaultOverviewAvatarProvider();
        $html = $provider->getAvatar(1, 'Bob', 'md', 'https://example.com/bob.jpg');

        self::assertStringContainsString('<img', $html);
        self::assertStringContainsString('src=\'https://example.com/bob.jpg\'', $html);
        self::assertStringContainsString('alt=\'Bob\'', $html);
        self::assertStringContainsString('w-10 h-10', $html);
    }

    public function testDifferentSizes(): void
    {
        $provider = new DefaultOverviewAvatarProvider();

        $xs = $provider->getAvatar(1, 'Charlie', 'xs');
        self::assertStringContainsString('w-6 h-6', $xs);

        $sm = $provider->getAvatar(1, 'Charlie', 'sm');
        self::assertStringContainsString('w-8 h-8', $sm);

        $md = $provider->getAvatar(1, 'Charlie', 'md');
        self::assertStringContainsString('w-10 h-10', $md);

        $lg = $provider->getAvatar(1, 'Charlie', 'lg');
        self::assertStringContainsString('w-12 h-12', $lg);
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
}
