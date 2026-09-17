<?php

declare(strict_types=1);

namespace Tests\Integration\Plugins\MediaLibraryPlugin;

use App\Core\Container;
use App\Database\Connection;
use App\Plugins\MediaLibraryPlugin\Application\Services\CollectionService;
use App\Plugins\MediaLibraryPlugin\Application\Services\TierListService;
use App\Plugins\MediaLibraryPlugin\Application\Services\TierTemplateService;
use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaItem;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaFormat;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaSeason;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaStatus;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaType;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaVisibility;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\TierTemplateStatus;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaItemRepositoryInterface;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaTierTemplateRepositoryInterface;
use App\Plugins\MediaLibraryPlugin\MediaLibraryPluginServiceProvider;
use App\Plugins\MediaLibraryPlugin\Migrations\CreateMediaLibraryTablesMigration;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class CollectionAndTierListServiceTest extends TestCase
{
    private CollectionService $collectionService;
    private TierListService $tierListService;
    private TierTemplateService $templateService;
    private MediaItemRepositoryInterface $itemRepo;
    private MediaTierTemplateRepositoryInterface $templateRepo;
    private MediaItem $item1;
    private MediaItem $item2;

    protected function setUp(): void
    {
        $container = Container::getInstance();
        $provider = new MediaLibraryPluginServiceProvider();
        $provider->register($container);

        $conn = app(Connection::class);
        $migration = new CreateMediaLibraryTablesMigration();
        $migration->up($conn->getPdo());

        $pdo = $conn->getPdo();
        $pdo->exec('DELETE FROM media_tier_lists');
        $pdo->exec('DELETE FROM media_tier_templates');
        $pdo->exec('DELETE FROM media_custom_list_items');
        $pdo->exec('DELETE FROM media_custom_lists');
        $pdo->exec('DELETE FROM media_entries');
        $pdo->exec('DELETE FROM media_items');

        $this->collectionService = app(CollectionService::class);
        $this->tierListService = app(TierListService::class);
        $this->templateService = app(TierTemplateService::class);
        $this->itemRepo = app(MediaItemRepositoryInterface::class);
        $this->templateRepo = app(MediaTierTemplateRepositoryInterface::class);

        $now = date('Y-m-d H:i:s');
        $media1 = new MediaItem(
            null,
            'default',
            MediaType::ANIME,
            MediaFormat::TV,
            MediaStatus::FINISHED,
            MediaSeason::FALL,
            2022,
            'Chainsaw Man',
            'Chainsaw Man',
            'チェンソーマン',
            'Devil hunters.',
            'https://example.com/csm.jpg',
            null,
            12,
            null,
            null,
            24,
            8.5,
            150000,
            false,
            44511,
            null,
            null,
            null,
            null,
            null,
            $now,
            $now
        );
        $id1 = $this->itemRepo->save($media1);
        $media1->setId($id1);
        $this->item1 = $media1;

        $media2 = new MediaItem(
            null,
            'default',
            MediaType::ANIME,
            MediaFormat::TV,
            MediaStatus::FINISHED,
            MediaSeason::SPRING,
            2019,
            'Kimetsu no Yaiba',
            'Demon Slayer',
            '鬼滅の刃',
            'Demon slayers.',
            'https://example.com/kny.jpg',
            null,
            26,
            null,
            null,
            24,
            8.5,
            200000,
            false,
            38000,
            null,
            null,
            null,
            null,
            null,
            $now,
            $now
        );
        $id2 = $this->itemRepo->save($media2);
        $media2->setId($id2);
        $this->item2 = $media2;
    }

    public function testCollectionLifecycleAndItems(): void
    {
        $list = $this->collectionService->create(
            1,
            'My Favorite Anime',
            'my-favorite-anime',
            'Best shows',
            MediaVisibility::PUBLIC,
            true
        );

        $this->assertNotNull($list->getId());
        $this->assertSame('My Favorite Anime', $list->getTitle());
        $this->assertTrue($list->isRanked());

        $itemEntry1 = $this->collectionService->addItem(1, (int)$list->getId(), (int)$this->item1->getId(), 'Episode 8 was peak');
        $this->assertNotNull($itemEntry1->getId());
        $this->assertSame(0, $itemEntry1->getPosition());

        $itemEntry2 = $this->collectionService->addItem(1, (int)$list->getId(), (int)$this->item2->getId(), 'Animation masterpiece');
        $this->assertSame(1, $itemEntry2->getPosition());

        $this->expectException(InvalidArgumentException::class);
        $this->collectionService->addItem(1, (int)$list->getId(), (int)$this->item1->getId());
    }

    public function testCollectionUpdateDuplicateAndDelete(): void
    {
        $list = $this->collectionService->create(
            1,
            'Original List',
            'original-list',
            'Description',
            MediaVisibility::PUBLIC
        );

        $this->collectionService->addItem(1, (int)$list->getId(), (int)$this->item1->getId());

        $updated = $this->collectionService->update(1, (int)$list->getId(), [
            'title' => 'Renamed List',
            'visibility' => MediaVisibility::FRIENDS_ONLY,
        ]);

        $this->assertSame('Renamed List', $updated->getTitle());
        $this->assertSame(MediaVisibility::FRIENDS_ONLY, $updated->getVisibility());

        $duplicate = $this->collectionService->duplicate(2, (int)$list->getId());
        $this->assertSame(2, $duplicate->getUserId());
        $this->assertSame(MediaVisibility::PRIVATE, $duplicate->getVisibility());

        $this->collectionService->delete(1, (int)$list->getId());

        $this->expectException(InvalidArgumentException::class);
        $this->collectionService->update(1, (int)$list->getId(), ['title' => 'Fail']);
    }

    public function testTierTemplateModerationWorkflow(): void
    {
        $defaultTiers = [
            ['id' => 's', 'label' => 'S', 'color' => '#ff7f7f'],
            ['id' => 'a', 'label' => 'A', 'color' => '#ffbf7f'],
        ];
        $pool = [(int)$this->item1->getId(), (int)$this->item2->getId()];

        $template = $this->templateService->create(
            1,
            'Best Modern Battle Shonen',
            'best-modern-battle-shonen',
            'Template for ranking shonen anime',
            'Anime',
            $defaultTiers,
            $pool
        );

        $this->assertSame(TierTemplateStatus::DRAFT, $template->getStatus());

        $submitted = $this->templateService->submitForApproval(1, (int)$template->getId());
        $this->assertSame(TierTemplateStatus::PENDING_APPROVAL, $submitted->getStatus());

        $approved = $this->templateService->approve(99, (int)$template->getId());
        $this->assertSame(TierTemplateStatus::APPROVED, $approved->getStatus());
        $this->assertSame(99, $approved->getApprovedBy());
        $this->assertNotNull($approved->getApprovedAt());

        $rejected = $this->templateService->reject(99, (int)$template->getId(), 'Needs more items');
        $this->assertSame(TierTemplateStatus::REJECTED, $rejected->getStatus());
        $this->assertSame('Needs more items', $rejected->getRejectionReason());
    }

    public function testTierListCreateFromTemplateAndUsageCount(): void
    {
        $defaultTiers = [
            ['id' => 's', 'label' => 'S', 'color' => '#ff7f7f'],
            ['id' => 'a', 'label' => 'A', 'color' => '#ffbf7f'],
        ];
        $pool = [(int)$this->item1->getId(), (int)$this->item2->getId()];

        $template = $this->templateService->create(
            1,
            'Template for Cloning',
            'template-for-cloning',
            'Clone me',
            'Anime',
            $defaultTiers,
            $pool
        );
        $this->templateService->approve(99, (int)$template->getId());

        $tierList = $this->tierListService->createFromTemplate(
            2,
            (int)$template->getId(),
            'User 2 Ranking',
            'user-2-ranking'
        );

        $this->assertNotNull($tierList->getId());
        $this->assertSame((int)$template->getId(), $tierList->getTemplateId());
        $this->assertSame(2, $tierList->getUserId());

        $reloadedTemplate = $this->templateRepo->findById((int)$template->getId());
        $this->assertNotNull($reloadedTemplate);
        $this->assertSame(1, $reloadedTemplate->getUsageCount());

        $updatedTierList = $this->tierListService->update(2, (int)$tierList->getId(), [
            'cover_entry_id' => (int)$this->item1->getId(),
            'cover_image_path' => 'https://example.com/cover.jpg',
            'tiers' => [
                'rows' => [
                    ['id' => 's', 'label' => 'S', 'color' => '#ff7f7f', 'items' => [(int)$this->item1->getId()]],
                    ['id' => 'a', 'label' => 'A', 'color' => '#ffbf7f', 'items' => [(int)$this->item2->getId()]],
                ],
                'pool' => [],
            ],
        ]);

        $this->assertSame((int)$this->item1->getId(), $updatedTierList->getCoverEntryId());
        $this->assertSame('https://example.com/cover.jpg', $updatedTierList->getCoverImagePath());

        $duplicateTierList = $this->tierListService->duplicate(3, (int)$tierList->getId());
        $this->assertSame(3, $duplicateTierList->getUserId());
        $this->assertSame(MediaVisibility::PRIVATE, $duplicateTierList->getVisibility());

        $this->tierListService->delete(2, (int)$tierList->getId());
        $this->expectException(InvalidArgumentException::class);
        $this->tierListService->update(2, (int)$tierList->getId(), ['title' => 'Fail']);
    }
}
