<?php

declare(strict_types=1);

namespace Tests\Unit\Plugins\ForumOverview;

use App\Plugins\ForumOverviewPlugin\Components\ForumOverviewComponent;
use App\Plugins\ForumOverviewPlugin\DTO\OverviewSettings;
use App\Plugins\ForumOverviewPlugin\DTO\OverviewSnapshot;
use App\Plugins\ForumOverviewPlugin\Infrastructure\Services\OverviewDataService;
use App\Plugins\ForumOverviewPlugin\Ports\OverviewAvatarProviderInterface;
use App\Plugins\ForumOverviewPlugin\Ports\OverviewQueryPortInterface;
use App\Plugins\ForumOverviewPlugin\Ports\OverviewSettingsRepositoryInterface;
use App\View\Components\ComponentRegistry;
use PHPUnit\Framework\TestCase;

final class OverviewComponentTest extends TestCase
{
    public function testComponentMetadataAndProperties(): void
    {
        $component = new ForumOverviewComponent();

        self::assertSame('forum-overview', $component->getName());
        self::assertSame('forum', $component->getCategory());
        self::assertSame('table-columns', $component->getIcon());

        $defaultProps = $component->getDefaultProps();
        self::assertArrayHasKey('mode', $defaultProps);
        self::assertArrayHasKey('density', $defaultProps);
        self::assertSame('inherit', $defaultProps['mode']);
        self::assertSame('inherit', $defaultProps['density']);

        $editableProps = $component->getEditableProps();
        self::assertArrayHasKey('mode', $editableProps);
        self::assertArrayHasKey('density', $editableProps);
        self::assertStringContainsString('inherit,tabs,columns', $editableProps['mode']);
    }

    public function testComponentRegistryOwnerLifecycle(): void
    {
        $registry = new ComponentRegistry();
        $component = new ForumOverviewComponent();

        $registry->register($component, 'forum_overview');
        self::assertTrue($registry->has('forum-overview'));
        self::assertSame($component, $registry->get('forum-overview'));

        $registry->unregisterOwner('forum_overview');
        self::assertFalse($registry->has('forum-overview'));
    }

    public function testComponentRendersViaOverviewDataService(): void
    {
        $settingsRepo = new class implements OverviewSettingsRepositoryInterface {
            public function get(string $tenantKey): OverviewSettings
            {
                return OverviewSettings::default();
            }

            public function save(string $tenantKey, OverviewSettings $settings): void
            {
            }

            public function reset(string $tenantKey): void
            {
            }
        };

        $queryPort = new class implements OverviewQueryPortInterface {
            public function fetch(\App\Plugins\ForumOverviewPlugin\DTO\OverviewQuery $query): OverviewSnapshot
            {
                return new OverviewSnapshot($query->tenantKey, [], '2026-09-04 12:00:00');
            }
        };

        $avatarProvider = new class implements OverviewAvatarProviderInterface {
            public function getAvatar(int $userId, string $username, string $size = 'sm', ?string $photoUrl = null): string
            {
                return '<span>avatar</span>';
            }

            public function getAvatarUrl(int $userId, string $username): ?string
            {
                return null;
            }
        };

        $service = new OverviewDataService(
            $settingsRepo,
            $queryPort,
            $avatarProvider
        );

        $component = new ForumOverviewComponent($service);
        $html = $component->render(['mode' => 'inherit', 'density' => 'inherit'], ['widget_id' => 'overview-test']);

        self::assertNotEmpty($html);
        self::assertStringContainsString('overview-shell', $html);
        self::assertStringContainsString('data-overview-root', $html);
        self::assertStringContainsString('role="tablist"', $html);
        self::assertStringContainsString('aria-selected="true"', $html);
        self::assertStringContainsString('data-overview-collapse', $html);
        self::assertStringContainsString('overview-new-topic-btn', $html);
    }
}
