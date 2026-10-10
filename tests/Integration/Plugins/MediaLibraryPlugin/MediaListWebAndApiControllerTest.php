<?php

declare(strict_types=1);

namespace Tests\Integration\Plugins\MediaLibraryPlugin;

use App\Core\Container;
use App\Database\Connection;
use App\Http\Psr7Request;
use App\Plugins\MediaLibraryPlugin\Application\Services\MediaListProjectionRebuilder;
use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaCustomList;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaVisibility;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaCustomListRepositoryInterface;
use App\Plugins\MediaLibraryPlugin\HTTP\Controllers\Api\MediaListApiController;
use App\Plugins\MediaLibraryPlugin\HTTP\Controllers\Web\MediaListWebController;
use App\Plugins\MediaLibraryPlugin\MediaLibraryPluginServiceProvider;
use App\Plugins\MediaLibraryPlugin\Migrations\CreateMediaLibraryTablesMigration;
use App\Plugins\MediaLibraryPlugin\Migrations\SeedMediaLibraryPermissionsMigration;
use PDO;
use PHPUnit\Framework\TestCase;

final class MediaListWebAndApiControllerTest extends TestCase
{
    private PDO $pdo;
    private MediaListWebController $webController;
    private MediaListApiController $apiController;
    private MediaCustomListRepositoryInterface $listRepo;
    private MediaListProjectionRebuilder $rebuilder;
    private int $publicListId;
    private int $privateListId;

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
        $this->pdo->exec('DELETE FROM users WHERE id IN (2001, 2002)');

        $now = date('Y-m-d H:i:s');
        $stmtUser = $this->pdo->prepare('INSERT INTO users (id, username, email, password_hash, status, is_active, role_id, created_at, updated_at) VALUES (?, ?, ?, ?, 1, 1, ?, ?, ?)');
        $stmtUser->execute([2001, 'alice2001', 'alice2001@example.com', 'hash', 4, $now, $now]);
        $stmtUser->execute([2002, 'bob2002', 'bob2002@example.com', 'hash', 4, $now, $now]);

        $_SESSION = [];

        $this->webController = app(MediaListWebController::class);
        $this->apiController = app(MediaListApiController::class);
        $this->listRepo = app(MediaCustomListRepositoryInterface::class);
        $this->rebuilder = app(MediaListProjectionRebuilder::class);

        $pub = new MediaCustomList(null, 'default', 2001, 'Alice Top', 'alice-top', 'Awesome list', MediaVisibility::PUBLIC, false, 0, $now, $now);
        $this->publicListId = $this->listRepo->save($pub);
        $this->rebuilder->rebuildForCustomList($this->publicListId, 'default');

        $priv = new MediaCustomList(null, 'default', 2001, 'Alice Secret', 'alice-secret', null, MediaVisibility::PRIVATE, false, 0, $now, $now);
        $this->privateListId = $this->listRepo->save($priv);
        $this->rebuilder->rebuildForCustomList($this->privateListId, 'default');
    }

    protected function tearDown(): void
    {
        $this->pdo->exec('DELETE FROM media_list_likes');
        $this->pdo->exec('DELETE FROM media_list_discovery_index');
        $this->pdo->exec('DELETE FROM media_tier_lists');
        $this->pdo->exec('DELETE FROM media_custom_list_items');
        $this->pdo->exec('DELETE FROM media_custom_lists');
        $this->pdo->exec('DELETE FROM users WHERE id IN (2001, 2002)');
        $_SESSION = [];
        parent::tearDown();
    }

    public function testIndexWebReturns200Html(): void
    {
        $req = new Psr7Request('GET', '/lists');
        $res = $this->webController->index($req);

        $this->assertSame(200, $res->getStatusCode());
        $body = (string)$res->getBody();
        $this->assertStringContainsString('data-discovery-root', $body);
        $this->assertStringContainsString('Alice Top', $body);
        $this->assertStringNotContainsString('Alice Secret', $body);
    }

    public function testIndexWebHtmxFragmentReturnsPartialGrid(): void
    {
        $req = new Psr7Request('GET', '/lists', ['HX-Request' => 'true']);
        $res = $this->webController->index($req);

        $this->assertSame(200, $res->getStatusCode());
        $body = (string)$res->getBody();
        $this->assertStringContainsString('media-discovery-grid', $body);
        $this->assertStringNotContainsString('data-discovery-root', $body);
    }

    public function testMineWebRedirectsGuestToLogin(): void
    {
        $req = new Psr7Request('GET', '/lists/mine');
        $res = $this->webController->mine($req);

        $this->assertSame(302, $res->getStatusCode());
        $this->assertStringContainsString('/login', $res->getHeaderLine('Location'));
    }

    public function testMineWebReturns200ForAuthenticatedUser(): void
    {
        $_SESSION['user'] = [
            'id' => 2001,
            'username' => 'alice2001',
            'role_id' => 4,
        ];

        $req = new Psr7Request('GET', '/lists/mine');
        $res = $this->webController->mine($req);

        $this->assertSame(200, $res->getStatusCode());
        $body = (string)$res->getBody();
        $this->assertStringContainsString('data-mine-mode="true"', $body);
        $this->assertStringContainsString('Alice Top', $body);
        $this->assertStringContainsString('Alice Secret', $body);
    }

    public function testRedirectCollectionsForGuestAndAuth(): void
    {
        $req = new Psr7Request('GET', '/collections');

        $guestRes = $this->webController->redirectCollections($req);
        $this->assertSame(302, $guestRes->getStatusCode());
        $this->assertSame('/lists?kind=collection', $guestRes->getHeaderLine('Location'));

        $_SESSION['user'] = ['id' => 2001, 'role_id' => 4];
        $authRes = $this->webController->redirectCollections($req);
        $this->assertSame(302, $authRes->getStatusCode());
        $this->assertSame('/lists/mine?kind=collection', $authRes->getHeaderLine('Location'));
    }

    public function testRedirectTierLists(): void
    {
        $req = new Psr7Request('GET', '/tier-lists');
        $res = $this->webController->redirectTierLists($req);

        $this->assertSame(302, $res->getStatusCode());
        $this->assertStringContainsString('/lists', $res->getHeaderLine('Location'));
    }

    public function testApiDiscoveryListReturnsJsonContract(): void
    {
        $req = new Psr7Request('GET', '/api/v1/lists');
        $res = $this->apiController->index($req);

        $this->assertSame(200, $res->getStatusCode());
        $data = json_decode((string)$res->getBody(), true);

        $this->assertIsArray($data);
        $this->assertArrayHasKey('data', $data);
        $this->assertArrayHasKey('meta', $data);
        $this->assertArrayHasKey('filters', $data);
        $this->assertArrayHasKey('capabilities', $data);
        $this->assertSame(1, $data['meta']['total']);
        $this->assertSame('Alice Top', $data['data'][0]['title']);
    }

    public function testApiLikeAndUnlikeEndpoints(): void
    {
        $_SESSION['user'] = ['id' => 2002, 'role_id' => 4];

        $likeReq = (new Psr7Request('PUT', '/api/v1/lists/collection/' . $this->publicListId . '/like'))
            ->withAttribute('kind', 'collection')
            ->withAttribute('id', (string)$this->publicListId);

        $likeRes = $this->apiController->like($likeReq);
        $this->assertSame(200, $likeRes->getStatusCode());
        $likeData = json_decode((string)$likeRes->getBody(), true);
        $this->assertTrue($likeData['data']['success']);
        $this->assertTrue($likeData['data']['liked']);
        $this->assertSame(1, $likeData['data']['like_count']);

        $unlikeReq = (new Psr7Request('DELETE', '/api/v1/lists/collection/' . $this->publicListId . '/like'))
            ->withAttribute('kind', 'collection')
            ->withAttribute('id', (string)$this->publicListId);

        $unlikeRes = $this->apiController->unlike($unlikeReq);
        $this->assertSame(200, $unlikeRes->getStatusCode());
        $unlikeData = json_decode((string)$unlikeRes->getBody(), true);
        $this->assertTrue($unlikeData['data']['success']);
        $this->assertFalse($unlikeData['data']['liked']);
        $this->assertSame(0, $unlikeData['data']['like_count']);
    }

    public function testApiLikePrivateListReturns404(): void
    {
        $_SESSION['user'] = ['id' => 2002, 'role_id' => 4];

        $req = (new Psr7Request('PUT', '/api/v1/lists/collection/' . $this->privateListId . '/like'))
            ->withAttribute('kind', 'collection')
            ->withAttribute('id', (string)$this->privateListId);

        $res = $this->apiController->like($req);
        $this->assertSame(404, $res->getStatusCode());
    }
}
