<?php

declare(strict_types=1);

namespace Tests\Integration\Plugins\MediaLibraryPlugin;

use App\Core\Container;
use App\Database\Connection;
use App\Plugins\MediaLibraryPlugin\Application\DTOs\MediaListDiscoveryFilters;
use App\Plugins\MediaLibraryPlugin\Application\Services\MediaListLikeService;
use App\Plugins\MediaLibraryPlugin\Application\Services\MediaListProjectionRebuilder;
use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaCustomList;
use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaTierList;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaVisibility;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaCustomListRepositoryInterface;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaListDiscoveryRepositoryInterface;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaTierListRepositoryInterface;
use App\Plugins\MediaLibraryPlugin\MediaLibraryPluginServiceProvider;
use App\Plugins\MediaLibraryPlugin\Migrations\CreateMediaLibraryTablesMigration;
use App\Plugins\MediaLibraryPlugin\Migrations\SeedMediaLibraryPermissionsMigration;
use PDO;
use PHPUnit\Framework\TestCase;

final class MediaListDiscoveryRepositoryTest extends TestCase
{
    private PDO $pdo;
    private MediaListDiscoveryRepositoryInterface $discoveryRepo;
    private MediaCustomListRepositoryInterface $listRepo;
    private MediaTierListRepositoryInterface $tierRepo;
    private MediaListProjectionRebuilder $rebuilder;
    private MediaListLikeService $likeService;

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
        $this->pdo->exec('DELETE FROM user_friendships WHERE requester_id IN (1001, 1002, 1003) OR addressee_id IN (1001, 1002, 1003)');
        $this->pdo->exec('DELETE FROM user_privacy_settings WHERE user_id IN (1001, 1002, 1003)');
        $this->pdo->exec('DELETE FROM users WHERE id IN (1001, 1002, 1003)');

        $now = date('Y-m-d H:i:s');
        $stmtUser = $this->pdo->prepare('INSERT INTO users (id, username, email, password_hash, status, is_active, role_id, created_at, updated_at) VALUES (?, ?, ?, ?, 1, 1, ?, ?, ?)');
        $stmtUser->execute([1001, 'alice1001', 'alice1001@example.com', 'hash', 4, $now, $now]);
        $stmtUser->execute([1002, 'bob1002', 'bob1002@example.com', 'hash', 4, $now, $now]);
        $stmtUser->execute([1003, 'charlie1003', 'charlie1003@example.com', 'hash', 4, $now, $now]);

        $this->discoveryRepo = app(MediaListDiscoveryRepositoryInterface::class);
        $this->listRepo = app(MediaCustomListRepositoryInterface::class);
        $this->tierRepo = app(MediaTierListRepositoryInterface::class);
        $this->rebuilder = app(MediaListProjectionRebuilder::class);
        $this->likeService = app(MediaListLikeService::class);

        (new \App\Plugins\TierListPlugin\TierListPlugin())->attach();
    }

    protected function tearDown(): void
    {
        $this->pdo->exec('DELETE FROM media_list_likes');
        $this->pdo->exec('DELETE FROM media_list_discovery_index');
        $this->pdo->exec('DELETE FROM media_tier_lists');
        $this->pdo->exec('DELETE FROM media_custom_list_items');
        $this->pdo->exec('DELETE FROM media_custom_lists');
        $this->pdo->exec('DELETE FROM user_friendships WHERE requester_id IN (1001, 1002, 1003) OR addressee_id IN (1001, 1002, 1003)');
        $this->pdo->exec('DELETE FROM user_privacy_settings WHERE user_id IN (1001, 1002, 1003)');
        $this->pdo->exec('DELETE FROM users WHERE id IN (1001, 1002, 1003)');
        (new \App\Plugins\TierListPlugin\TierListPlugin())->detach();
        parent::tearDown();
    }

    public function testDiscoveryExcludesPrivateListsStrictly(): void
    {
        $publicList = new MediaCustomList(
            null,
            'default',
            1001,
            'Alice Public',
            'alice-public',
            null,
            MediaVisibility::PUBLIC,
            false,
            0,
            date('Y-m-d H:i:s'),
            date('Y-m-d H:i:s')
        );
        $pubId = $this->listRepo->save($publicList);
        $this->rebuilder->rebuildForCustomList($pubId, 'default');

        $privateList = new MediaCustomList(
            null,
            'default',
            1001,
            'Alice Private',
            'alice-private',
            null,
            MediaVisibility::PRIVATE,
            false,
            0,
            date('Y-m-d H:i:s'),
            date('Y-m-d H:i:s')
        );
        $privId = $this->listRepo->save($privateList);
        $this->rebuilder->rebuildForCustomList($privId, 'default');

        $filters = new MediaListDiscoveryFilters();

        $guestResult = $this->discoveryRepo->paginate($filters, 0, null, 'default');
        $this->assertSame(1, $guestResult->getTotal());
        $this->assertSame('Alice Public', $guestResult->getItems()[0]->getTitle());

        $ownerResult = $this->discoveryRepo->paginate($filters, 1001, 4, 'default');
        $this->assertSame(1, $ownerResult->getTotal());
        $this->assertSame('Alice Public', $ownerResult->getItems()[0]->getTitle());

        $adminResult = $this->discoveryRepo->paginate($filters, 999, 1, 'default');
        $this->assertSame(1, $adminResult->getTotal());
        $this->assertSame('Alice Public', $adminResult->getItems()[0]->getTitle());
    }

    public function testGuestSeesOnlyPublicListsWithEveryoneProfile(): void
    {
        $this->pdo->prepare('INSERT INTO user_privacy_settings (user_id, profile_visibility) VALUES (?, ?)')
            ->execute([1001, 'everyone']);
        $this->pdo->prepare('INSERT INTO user_privacy_settings (user_id, profile_visibility) VALUES (?, ?)')
            ->execute([1002, 'nobody']);

        $id1 = $this->listRepo->save(new MediaCustomList(null, 'default', 1001, 'Alice Everyone', 'alice-ev', null, MediaVisibility::PUBLIC, false, 0, date('Y-m-d H:i:s'), date('Y-m-d H:i:s')));
        $this->rebuilder->rebuildForCustomList($id1, 'default');

        $id2 = $this->listRepo->save(new MediaCustomList(null, 'default', 1002, 'Bob Hidden', 'bob-hd', null, MediaVisibility::PUBLIC, false, 0, date('Y-m-d H:i:s'), date('Y-m-d H:i:s')));
        $this->rebuilder->rebuildForCustomList($id2, 'default');

        $filters = new MediaListDiscoveryFilters();
        $result = $this->discoveryRepo->paginate($filters, 0, null, 'default');

        $this->assertSame(1, $result->getTotal());
        $this->assertSame('Alice Everyone', $result->getItems()[0]->getTitle());
    }

    public function testMemberSeesFriendsOnlyListsWhenAcceptedFriend(): void
    {
        $this->pdo->prepare('INSERT INTO user_privacy_settings (user_id, profile_visibility) VALUES (?, ?)')
            ->execute([1001, 'everyone']);

        $friendsId = $this->listRepo->save(new MediaCustomList(null, 'default', 1001, 'Alice Friends Only', 'alice-friends', null, MediaVisibility::FRIENDS_ONLY, false, 0, date('Y-m-d H:i:s'), date('Y-m-d H:i:s')));
        $this->rebuilder->rebuildForCustomList($friendsId, 'default');

        $filters = new MediaListDiscoveryFilters();

        $beforeFriend = $this->discoveryRepo->paginate($filters, 1002, 4, 'default');
        $this->assertSame(0, $beforeFriend->getTotal());

        $this->pdo->prepare('INSERT INTO user_friendships (requester_id, addressee_id, status, created_at) VALUES (?, ?, 1, ?)')
            ->execute([1001, 1002, date('Y-m-d H:i:s')]);

        $afterFriend = $this->discoveryRepo->paginate($filters, 1002, 4, 'default');
        $this->assertSame(1, $afterFriend->getTotal());
        $this->assertSame('Alice Friends Only', $afterFriend->getItems()[0]->getTitle());
    }

    public function testFilterByKindAndMediaProfile(): void
    {
        $collId = $this->listRepo->save(new MediaCustomList(null, 'default', 1001, 'Coll Title', 'coll-title', null, MediaVisibility::PUBLIC, false, 0, date('Y-m-d H:i:s'), date('Y-m-d H:i:s')));
        $this->rebuilder->rebuildForCustomList($collId, 'default');

        $tierId = $this->tierRepo->save(new MediaTierList(null, 'default', 1001, null, 'Tier Title', 'tier-title', null, MediaVisibility::PUBLIC, null, null, ['rows' => [], 'pool' => []], date('Y-m-d H:i:s'), date('Y-m-d H:i:s')));
        $this->rebuilder->rebuildForTierList($tierId, 'default');

        $collFilter = new MediaListDiscoveryFilters(kind: 'collection');
        $collRes = $this->discoveryRepo->paginate($collFilter, 0, null, 'default');
        $this->assertSame(1, $collRes->getTotal());
        $this->assertSame('collection', $collRes->getItems()[0]->getKind()->value);

        $tierFilter = new MediaListDiscoveryFilters(kind: 'tier');
        $tierRes = $this->discoveryRepo->paginate($tierFilter, 0, null, 'default');
        $this->assertSame(1, $tierRes->getTotal());
        $this->assertSame('tier', $tierRes->getItems()[0]->getKind()->value);
    }

    public function testFindCardEnrichesLikeStatusForViewer(): void
    {
        $listId = $this->listRepo->save(new MediaCustomList(null, 'default', 1001, 'Like Card', 'like-card', null, MediaVisibility::PUBLIC, false, 0, date('Y-m-d H:i:s'), date('Y-m-d H:i:s')));
        $this->rebuilder->rebuildForCustomList($listId, 'default');

        $this->likeService->like(1002, 4, 'collection', $listId, 'default');

        $cardViewer2 = $this->discoveryRepo->findCard('collection', $listId, 1002, 4, 'default');
        $this->assertNotNull($cardViewer2);
        $this->assertTrue($cardViewer2->isLikedByViewer());
        $this->assertSame(1, $cardViewer2->getLikeCount());

        $cardViewer3 = $this->discoveryRepo->findCard('collection', $listId, 1003, 4, 'default');
        $this->assertNotNull($cardViewer3);
        $this->assertFalse($cardViewer3->isLikedByViewer());
        $this->assertSame(1, $cardViewer3->getLikeCount());
    }

    public function testGetUserListsReturnsPrivateListsForOwner(): void
    {
        $pubId = $this->listRepo->save(new MediaCustomList(null, 'default', 1001, 'Alice Pub', 'alice-pub', null, MediaVisibility::PUBLIC, false, 0, date('Y-m-d H:i:s'), date('Y-m-d H:i:s')));
        $privId = $this->listRepo->save(new MediaCustomList(null, 'default', 1001, 'Alice Priv', 'alice-priv', null, MediaVisibility::PRIVATE, false, 0, date('Y-m-d H:i:s'), date('Y-m-d H:i:s')));
        $this->rebuilder->rebuildForCustomList($pubId, 'default');
        $this->rebuilder->rebuildForCustomList($privId, 'default');

        $filters = new MediaListDiscoveryFilters();

        $ownerMine = $this->discoveryRepo->getUserLists(1001, $filters, 1001, 4, 'default');
        $this->assertSame(2, $ownerMine->getTotal());

        $otherMine = $this->discoveryRepo->getUserLists(1001, $filters, 1002, 4, 'default');
        $this->assertSame(1, $otherMine->getTotal());
        $this->assertSame('Alice Pub', $otherMine->getItems()[0]->getTitle());
    }

    public function testHydratedCardResolvesOwnerPresetAvatarUrl(): void
    {
        $this->pdo->prepare('UPDATE users SET avatar = ? WHERE id = ?')->execute(['preset:erza', 1001]);

        $pubId = $this->listRepo->save(new MediaCustomList(null, 'default', 1001, 'Alice Avatar List', 'alice-avatar', null, MediaVisibility::PUBLIC, false, 0, date('Y-m-d H:i:s'), date('Y-m-d H:i:s')));
        $this->rebuilder->rebuildForCustomList($pubId, 'default');

        $card = $this->discoveryRepo->findCard('collection', $pubId, 0, null, 'default');
        $this->assertNotNull($card);
        $owner = $card->getOwner();
        $this->assertSame('/assets/media/avatars/erza.webp', $owner['avatar_url']);
        $this->assertSame('preset:erza', $owner['avatar']);
    }
}
