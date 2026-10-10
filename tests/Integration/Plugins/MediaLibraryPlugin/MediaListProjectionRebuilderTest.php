<?php

declare(strict_types=1);

namespace Tests\Integration\Plugins\MediaLibraryPlugin;

use App\Core\Container;
use App\Database\Connection;
use App\Plugins\MediaLibraryPlugin\Application\Services\MediaListProjectionRebuilder;
use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaCustomList;
use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaCustomListItem;
use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaItem;
use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaTierList;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaFormat;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaSeason;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaStatus;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaType;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaVisibility;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaCustomListRepositoryInterface;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaItemRepositoryInterface;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaTierListRepositoryInterface;
use App\Plugins\MediaLibraryPlugin\MediaLibraryPluginServiceProvider;
use App\Plugins\MediaLibraryPlugin\Migrations\CreateMediaLibraryTablesMigration;
use PDO;
use PHPUnit\Framework\TestCase;

final class MediaListProjectionRebuilderTest extends TestCase
{
    private PDO $pdo;
    private MediaListProjectionRebuilder $rebuilder;
    private MediaCustomListRepositoryInterface $listRepo;
    private MediaTierListRepositoryInterface $tierRepo;
    private MediaItemRepositoryInterface $itemRepo;
    private MediaItem $animeItem;
    private MediaItem $mangaItem;

    protected function setUp(): void
    {
        $container = Container::getInstance();
        $provider = new MediaLibraryPluginServiceProvider();
        $provider->register($container);

        $conn = app(Connection::class);
        $this->pdo = $conn->getPdo();

        $migration = new CreateMediaLibraryTablesMigration();
        $migration->up($this->pdo);

        $this->pdo->exec('DELETE FROM media_list_likes');
        $this->pdo->exec('DELETE FROM media_list_discovery_index');
        $this->pdo->exec('DELETE FROM media_tier_lists');
        $this->pdo->exec('DELETE FROM media_custom_list_items');
        $this->pdo->exec('DELETE FROM media_custom_lists');
        $this->pdo->exec('DELETE FROM media_items');

        $this->rebuilder = app(MediaListProjectionRebuilder::class);
        $this->listRepo = app(MediaCustomListRepositoryInterface::class);
        $this->tierRepo = app(MediaTierListRepositoryInterface::class);
        $this->itemRepo = app(MediaItemRepositoryInterface::class);

        $now = date('Y-m-d H:i:s');
        $this->animeItem = new MediaItem(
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
            'Synopsis',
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
        $animeId = $this->itemRepo->save($this->animeItem);
        $this->animeItem->setId($animeId);

        $this->mangaItem = new MediaItem(
            null,
            'default',
            MediaType::MANGA,
            MediaFormat::MANGA,
            MediaStatus::RELEASING,
            null,
            null,
            'Berserk',
            'Berserk',
            'ベルセルク',
            'Synopsis',
            'https://example.com/berserk.jpg',
            null,
            null,
            364.0,
            41,
            null,
            9.2,
            200000,
            false,
            2,
            null,
            null,
            null,
            null,
            null,
            $now,
            $now
        );
        $mangaId = $this->itemRepo->save($this->mangaItem);
        $this->mangaItem->setId($mangaId);
    }

    public function testRebuildForCustomListComputesCountsAndUpsertsProjection(): void
    {
        $list = new MediaCustomList(
            null,
            'default',
            1,
            'My Favorite Anime',
            'my-favorite-anime',
            'Great shows',
            MediaVisibility::PUBLIC,
            true,
            0,
            date('Y-m-d H:i:s'),
            date('Y-m-d H:i:s')
        );
        $listId = $this->listRepo->save($list);
        $list->setId($listId);

        $this->listRepo->addItem(new MediaCustomListItem(null, $listId, (int)$this->animeItem->getId(), 1, 'Top 1', date('Y-m-d H:i:s')));

        $this->rebuilder->rebuildForCustomList($listId, 'default');

        $stmt = $this->pdo->prepare('SELECT * FROM media_list_discovery_index WHERE list_kind = ? AND list_id = ?');
        $stmt->execute(['collection', $listId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        $this->assertNotEmpty($row);
        $this->assertSame('My Favorite Anime', $row['title']);
        $this->assertSame('my-favorite-anime', $row['slug']);
        $this->assertSame(1, (int)$row['entries_count']);
        $this->assertSame(1, (int)$row['anime_count']);
        $this->assertSame(0, (int)$row['manga_count']);
        $this->assertSame('https://example.com/csm.jpg', $row['cover_image_path']);
        $this->assertSame((int)$this->animeItem->getId(), (int)$row['cover_entry_id']);
    }

    public function testRebuildForCustomListCoverFallbackWhenCoverItemRemoved(): void
    {
        $list = new MediaCustomList(
            null,
            'default',
            1,
            'Mixed List',
            'mixed-list',
            'Anime and manga',
            MediaVisibility::PUBLIC,
            false,
            0,
            date('Y-m-d H:i:s'),
            date('Y-m-d H:i:s')
        );
        $listId = $this->listRepo->save($list);
        $list->setId($listId);

        $this->listRepo->addItem(new MediaCustomListItem(null, $listId, (int)$this->animeItem->getId(), 1, null, date('Y-m-d H:i:s')));
        $this->listRepo->addItem(new MediaCustomListItem(null, $listId, (int)$this->mangaItem->getId(), 2, null, date('Y-m-d H:i:s')));

        $this->rebuilder->rebuildForCustomList($listId, 'default');
        $this->listRepo->removeItem($listId, (int)$this->animeItem->getId());

        $this->rebuilder->rebuildForCustomList($listId, 'default');

        $stmt = $this->pdo->prepare('SELECT * FROM media_list_discovery_index WHERE list_kind = ? AND list_id = ?');
        $stmt->execute(['collection', $listId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        $this->assertNotEmpty($row);
        $this->assertSame(1, (int)$row['entries_count']);
        $this->assertSame(0, (int)$row['anime_count']);
        $this->assertSame(1, (int)$row['manga_count']);
        $this->assertSame('https://example.com/berserk.jpg', $row['cover_image_path']);
        $this->assertSame((int)$this->mangaItem->getId(), (int)$row['cover_entry_id']);
    }

    public function testRebuildForTierListComputesCountsAndUpsertsProjection(): void
    {
        $tiers = [
            'rows' => [
                [
                    'id' => 'row_s',
                    'label' => 'S',
                    'color' => '#ff7f7f',
                    'items' => [(int)$this->animeItem->getId()]
                ]
            ],
            'pool' => [(int)$this->mangaItem->getId()]
        ];

        $tierList = new MediaTierList(
            null,
            'default',
            1,
            null,
            'Tier Ranking',
            'tier-ranking',
            'Tier description',
            MediaVisibility::PUBLIC,
            null,
            null,
            $tiers,
            date('Y-m-d H:i:s'),
            date('Y-m-d H:i:s')
        );
        $tierId = $this->tierRepo->save($tierList);
        $tierList->setId($tierId);

        $this->rebuilder->rebuildForTierList($tierId, 'default');

        $stmt = $this->pdo->prepare('SELECT * FROM media_list_discovery_index WHERE list_kind = ? AND list_id = ?');
        $stmt->execute(['tier', $tierId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        $this->assertNotEmpty($row);
        $this->assertSame('Tier Ranking', $row['title']);
        $this->assertSame(2, (int)$row['entries_count']);
        $this->assertSame(1, (int)$row['anime_count']);
        $this->assertSame(1, (int)$row['manga_count']);
    }

    public function testDeleteForListRemovesProjectionAndLikes(): void
    {
        $list = new MediaCustomList(
            null,
            'default',
            1,
            'To Delete',
            'to-delete',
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

        $this->pdo->prepare('INSERT INTO media_list_likes (tenant_id, list_kind, list_id, user_id, created_at) VALUES (?, ?, ?, ?, ?)')
            ->execute(['default', 'collection', $listId, 2, date('Y-m-d H:i:s')]);

        $this->rebuilder->deleteForList('collection', $listId, 'default');

        $stmt1 = $this->pdo->prepare('SELECT COUNT(*) FROM media_list_discovery_index WHERE list_kind = ? AND list_id = ?');
        $stmt1->execute(['collection', $listId]);
        $this->assertSame(0, (int)$stmt1->fetchColumn());

        $stmt2 = $this->pdo->prepare('SELECT COUNT(*) FROM media_list_likes WHERE list_kind = ? AND list_id = ?');
        $stmt2->execute(['collection', $listId]);
        $this->assertSame(0, (int)$stmt2->fetchColumn());
    }

    public function testRebuildAllRefreshesAllRecords(): void
    {
        $list = new MediaCustomList(
            null,
            'default',
            1,
            'Batch List',
            'batch-list',
            null,
            MediaVisibility::PUBLIC,
            false,
            0,
            date('Y-m-d H:i:s'),
            date('Y-m-d H:i:s')
        );
        $listId = $this->listRepo->save($list);
        $list->setId($listId);

        $this->pdo->exec('DELETE FROM media_list_discovery_index');

        $count = $this->rebuilder->rebuildAll('default', 50);
        $this->assertGreaterThanOrEqual(1, $count);

        $total = (int)$this->pdo->query('SELECT COUNT(*) FROM media_list_discovery_index')->fetchColumn();
        $this->assertGreaterThanOrEqual(1, $total);
    }
}
