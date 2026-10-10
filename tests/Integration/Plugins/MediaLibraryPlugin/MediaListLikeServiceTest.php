<?php

declare(strict_types=1);

namespace Tests\Integration\Plugins\MediaLibraryPlugin;

use App\Core\Container;
use App\Database\Connection;
use App\Plugins\MediaLibraryPlugin\Application\Services\MediaListLikeService;
use App\Plugins\MediaLibraryPlugin\Application\Services\MediaListProjectionRebuilder;
use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaCustomList;
use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaTierList;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaVisibility;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaCustomListRepositoryInterface;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaTierListRepositoryInterface;
use App\Plugins\MediaLibraryPlugin\MediaLibraryPluginServiceProvider;
use App\Plugins\MediaLibraryPlugin\Migrations\CreateMediaLibraryTablesMigration;
use App\Plugins\MediaLibraryPlugin\Migrations\SeedMediaLibraryPermissionsMigration;
use PDO;
use PHPUnit\Framework\TestCase;

final class MediaListLikeServiceTest extends TestCase
{
    private PDO $pdo;
    private MediaListLikeService $likeService;
    private MediaCustomListRepositoryInterface $listRepo;
    private MediaTierListRepositoryInterface $tierRepo;
    private MediaListProjectionRebuilder $rebuilder;

    protected function setUp(): void
    {
        $container = Container::getInstance();
        $provider = new MediaLibraryPluginServiceProvider();
        $provider->register($container);
        $plugin = new \App\Plugins\MediaLibraryPlugin\MediaLibraryPlugin();
        $plugin->attach($container);

        $conn = app(Connection::class);
        $this->pdo = $conn->getPdo();

        $migration = new CreateMediaLibraryTablesMigration();
        $migration->up($this->pdo);

        $permMigration = new SeedMediaLibraryPermissionsMigration();
        $permMigration->up($this->pdo);

        $this->pdo->exec('DELETE FROM media_list_likes');
        $this->pdo->exec('DELETE FROM media_list_discovery_index');
        $this->pdo->exec('DELETE FROM media_tier_lists');
        $this->pdo->exec('DELETE FROM media_custom_list_items');
        $this->pdo->exec('DELETE FROM media_custom_lists');

        $this->likeService = app(MediaListLikeService::class);
        $this->listRepo = app(MediaCustomListRepositoryInterface::class);
        $this->tierRepo = app(MediaTierListRepositoryInterface::class);
        $this->rebuilder = app(MediaListProjectionRebuilder::class);
    }

    public function testLikeCustomListIdempotentAndUpdatesCount(): void
    {
        $list = new MediaCustomList(
            null,
            'default',
            1,
            'Public List',
            'public-list',
            null,
            MediaVisibility::PUBLIC,
            false,
            0,
            date('Y-m-d H:i:s'),
            date('Y-m-d H:i:s')
        );
        $listId = $this->listRepo->save($list);
        $list->setId($listId);
        $this->rebuilder->rebuildForCustomList($listId, 'default');

        $res1 = $this->likeService->like(2, 4, 'collection', $listId, 'default');
        $this->assertTrue($res1['success']);
        $this->assertTrue($res1['liked']);
        $this->assertSame(1, $res1['like_count']);

        $res2 = $this->likeService->like(2, 4, 'collection', $listId, 'default');
        $this->assertTrue($res2['success']);
        $this->assertTrue($res2['liked']);
        $this->assertSame(1, $res2['like_count']);

        $stmt = $this->pdo->prepare('SELECT like_count FROM media_list_discovery_index WHERE list_kind = ? AND list_id = ?');
        $stmt->execute(['collection', $listId]);
        $this->assertSame(1, (int)$stmt->fetchColumn());

        $this->assertTrue($this->likeService->isLiked(2, 'collection', $listId, 'default'));
        $this->assertFalse($this->likeService->isLiked(3, 'collection', $listId, 'default'));
    }

    public function testUnlikeCustomListIdempotentAndDecreasesCount(): void
    {
        $list = new MediaCustomList(
            null,
            'default',
            1,
            'Unlikeable List',
            'unlikeable-list',
            null,
            MediaVisibility::PUBLIC,
            false,
            0,
            date('Y-m-d H:i:s'),
            date('Y-m-d H:i:s')
        );
        $listId = $this->listRepo->save($list);
        $list->setId($listId);
        $this->rebuilder->rebuildForCustomList($listId, 'default');

        $this->likeService->like(2, 4, 'collection', $listId, 'default');
        $this->likeService->like(3, 4, 'collection', $listId, 'default');

        $res1 = $this->likeService->unlike(2, 4, 'collection', $listId, 'default');
        $this->assertTrue($res1['success']);
        $this->assertFalse($res1['liked']);
        $this->assertSame(1, $res1['like_count']);

        $res2 = $this->likeService->unlike(2, 4, 'collection', $listId, 'default');
        $this->assertTrue($res2['success']);
        $this->assertFalse($res2['liked']);
        $this->assertSame(1, $res2['like_count']);

        $stmt = $this->pdo->prepare('SELECT like_count FROM media_list_discovery_index WHERE list_kind = ? AND list_id = ?');
        $stmt->execute(['collection', $listId]);
        $this->assertSame(1, (int)$stmt->fetchColumn());
    }

    public function testCannotLikePrivateListAsNonOwner(): void
    {
        $list = new MediaCustomList(
            null,
            'default',
            1,
            'Private Secret List',
            'private-secret-list',
            null,
            MediaVisibility::PRIVATE,
            false,
            0,
            date('Y-m-d H:i:s'),
            date('Y-m-d H:i:s')
        );
        $listId = $this->listRepo->save($list);
        $list->setId($listId);
        $this->rebuilder->rebuildForCustomList($listId, 'default');

        $this->expectException(\InvalidArgumentException::class);
        $this->likeService->like(2, 4, 'collection', $listId, 'default');
    }

    public function testCanUnlikeEvenIfListBecamePrivate(): void
    {
        $list = new MediaCustomList(
            null,
            'default',
            1,
            'Changing List',
            'changing-list',
            null,
            MediaVisibility::PUBLIC,
            false,
            0,
            date('Y-m-d H:i:s'),
            date('Y-m-d H:i:s')
        );
        $listId = $this->listRepo->save($list);
        $list->setId($listId);
        $this->rebuilder->rebuildForCustomList($listId, 'default');

        $this->likeService->like(2, 4, 'collection', $listId, 'default');

        $list->setVisibility(MediaVisibility::PRIVATE);
        $this->listRepo->update($list);

        $res = $this->likeService->unlike(2, 4, 'collection', $listId, 'default');
        $this->assertTrue($res['success']);
        $this->assertFalse($res['liked']);
        $this->assertSame(0, $res['like_count']);
    }

    public function testLikeTierListWorksIdentically(): void
    {
        $tierList = new MediaTierList(
            null,
            'default',
            1,
            null,
            'Tier To Like',
            'tier-to-like',
            null,
            MediaVisibility::PUBLIC,
            null,
            null,
            ['rows' => [], 'pool' => []],
            date('Y-m-d H:i:s'),
            date('Y-m-d H:i:s')
        );
        $tierId = $this->tierRepo->save($tierList);
        $tierList->setId($tierId);
        $this->rebuilder->rebuildForTierList($tierId, 'default');

        $likeRes = $this->likeService->like(2, 4, 'tier', $tierId, 'default');
        $this->assertTrue($likeRes['success']);
        $this->assertSame(1, $likeRes['like_count']);

        $unlikeRes = $this->likeService->unlike(2, 4, 'tier', $tierId, 'default');
        $this->assertTrue($unlikeRes['success']);
        $this->assertSame(0, $unlikeRes['like_count']);
    }
}
