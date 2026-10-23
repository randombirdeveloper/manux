<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Console\Commands\DbSchemaSnapshotCommand;
use App\Infrastructure\Persistence\Metadata\EntityMetadataRegistry;
use App\Modules\Discovery\Domain\Enums\SearchMode;
use App\Modules\Discovery\DTO\SearchRequest;
use App\Modules\IdentityAccess\Domain\Enums\SecurityPolicyMode;
use App\Services\DiscussionQueryResult;
use App\View\Components\Forum\DiscussionToolbarChipRenderer;
use Manux\Extension\MercureRealtime\MercureTopicRegistry;
use Marketplace\Domain\Enums\CatalogVisibility;
use Marketplace\Domain\Enums\ExtensionVersionStatus;
use Marketplace\Domain\Enums\MarketplaceExtensionStatus;
use PHPUnit\Framework\TestCase;

final class ImprovementPlanVerificationTest extends TestCase
{
    public function testMarketplaceEnumsProvideExpectedValues(): void
    {
        self::assertSame('active', MarketplaceExtensionStatus::ACTIVE->value);
        self::assertSame('suspended', MarketplaceExtensionStatus::SUSPENDED->value);
        self::assertSame('archived', MarketplaceExtensionStatus::ARCHIVED->value);

        self::assertSame('published', ExtensionVersionStatus::PUBLISHED->value);
        self::assertSame('awaiting_human_review', ExtensionVersionStatus::AWAITING_HUMAN_REVIEW->value);
        self::assertSame('automated_rejected', ExtensionVersionStatus::AUTOMATED_REJECTED->value);
        self::assertSame('yanked', ExtensionVersionStatus::YANKED->value);

        self::assertSame('public', CatalogVisibility::PUBLIC->value);
        self::assertSame('private', CatalogVisibility::PRIVATE->value);
        self::assertSame('unlisted', CatalogVisibility::UNLISTED->value);
    }

    public function testSearchModeEnumAndSearchRequestIntegration(): void
    {
        self::assertSame('keyword', SearchMode::KEYWORD->value);
        self::assertSame('semantic', SearchMode::SEMANTIC->value);
        self::assertSame('hybrid', SearchMode::HYBRID->value);
        self::assertSame('search_engine.mode_hybrid', SearchMode::HYBRID->labelKey());

        $defaultRequest = SearchRequest::fromArray(['q' => 'hexagonal']);
        self::assertSame(SearchMode::KEYWORD, $defaultRequest->mode);

        $hybridRequest = SearchRequest::fromArray(['q' => 'hexagonal', 'mode' => 'HYBRID']);
        self::assertSame(SearchMode::HYBRID, $hybridRequest->mode);

        $invalidModeRequest = SearchRequest::fromArray(['q' => 'hexagonal', 'mode' => 'unknown']);
        self::assertSame(SearchMode::KEYWORD, $invalidModeRequest->mode);
    }

    public function testSecurityPolicyModeEnumContract(): void
    {
        self::assertTrue(SecurityPolicyMode::STRICT->enforcesDeviceBinding());
        self::assertFalse(SecurityPolicyMode::BALANCED->enforcesDeviceBinding());
        self::assertFalse(SecurityPolicyMode::MONITOR->enforcesDeviceBinding());

        self::assertSame(30, SecurityPolicyMode::STRICT->maxIdleMinutes());
        self::assertSame(120, SecurityPolicyMode::BALANCED->maxIdleMinutes());
        self::assertSame(720, SecurityPolicyMode::MONITOR->maxIdleMinutes());
        self::assertSame('sessions.policy_mode_strict', SecurityPolicyMode::STRICT->labelKey());
    }

    public function testMercureTopicRegistryReplyTopicsAndSweetAlertDataset(): void
    {
        $registry = new MercureTopicRegistry('https://forum.example.com/');
        self::assertSame('https://forum.example.com/realtime/threads/42/replies', $registry->threadReplies(42));

        $dataset = $registry->buildReplyToastDataset(
            42,
            'New replies available',
            '3 new replies have been posted in this topic.',
            'Load new replies'
        );

        self::assertSame('https://forum.example.com/realtime/threads/42/replies', $dataset['data-mercure-topic']);
        self::assertSame('New replies available', $dataset['data-swal-title']);
        self::assertSame('3 new replies have been posted in this topic.', $dataset['data-swal-text']);
        self::assertSame('Load new replies', $dataset['data-swal-confirm']);
        self::assertSame('info', $dataset['data-swal-icon']);
    }

    public function testDbSchemaSnapshotCommandExportsValidSnapshotPayload(): void
    {
        $command = new DbSchemaSnapshotCommand(new EntityMetadataRegistry(), null);

        ob_start();
        try {
            $exitCode = $command->handle(['--stdout']);
            $output = (string)ob_get_contents();
        } finally {
            ob_end_clean();
        }

        self::assertSame(0, $exitCode);

        $decoded = json_decode($output, true);

        self::assertIsArray($decoded);
        self::assertGreaterThan(50, $decoded['table_count'] ?? 0);
        self::assertSame(0, $decoded['drift_count'] ?? -1);
        self::assertArrayHasKey('threads', $decoded['tables'] ?? []);
    }

    public function testDiscussionToolbarChipRendererOutputsEmptyStringWhenNoFiltersActive(): void
    {
        $renderer = new DiscussionToolbarChipRenderer();
        $result = new DiscussionQueryResult(
            [],
            0,
            1,
            20,
            1,
            0,
            \App\Domain\Enums\ThreadSortMode::ACTIVITY,
            null,
            null,
            null,
            false,
            false,
            false,
            null,
            null
        );
        $html = $renderer->render('/discussions', $result, [], [], false, 'discussion-list-region');

        self::assertSame('', $html);
    }
}


