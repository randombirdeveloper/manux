<?php

declare(strict_types=1);

namespace Tests\Integration\Plugins\MediaLibraryPlugin;

use App\Core\Container;
use App\Database\Connection;
use App\Http\Psr7Request;
use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaItem;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaFormat;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaSeason;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaStatus;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaType;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaItemRepositoryInterface;
use App\Plugins\MediaLibraryPlugin\HTTP\Controllers\Api\CollectionApiController;
use App\Plugins\MediaLibraryPlugin\HTTP\Controllers\Api\LibraryApiController;
use App\Plugins\MediaLibraryPlugin\HTTP\Controllers\Api\MediaCatalogApiController;
use App\Plugins\MediaLibraryPlugin\HTTP\Controllers\Api\TierListApiController;
use App\Plugins\MediaLibraryPlugin\HTTP\Controllers\Api\TierTemplateApiController;
use App\Plugins\MediaLibraryPlugin\MediaLibraryPluginServiceProvider;
use App\Plugins\MediaLibraryPlugin\Migrations\CreateMediaLibraryTablesMigration;
use PHPUnit\Framework\TestCase;

final class MediaApiControllersTest extends TestCase
{
    private MediaItemRepositoryInterface $itemRepo;
    private MediaCatalogApiController $catalogController;
    private LibraryApiController $libraryController;
    private CollectionApiController $collectionController;
    private TierListApiController $tierListController;
    private TierTemplateApiController $templateController;
    private MediaItem $sampleItem;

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

        $_SESSION = [];

        $this->itemRepo = app(MediaItemRepositoryInterface::class);
        $this->catalogController = app(MediaCatalogApiController::class);
        $this->libraryController = app(LibraryApiController::class);
        $this->collectionController = app(CollectionApiController::class);
        $this->tierListController = app(TierListApiController::class);
        $this->templateController = app(TierTemplateApiController::class);

        $now = date('Y-m-d H:i:s');
        $item = new MediaItem(
            null,
            'default',
            MediaType::ANIME,
            MediaFormat::TV,
            MediaStatus::FINISHED,
            MediaSeason::SPRING,
            2021,
            '86: Eighty Six',
            '86 Eighty-Six',
            '86―エイティシックス―',
            'Mecha anime series.',
            'https://example.com/86.jpg',
            null,
            11,
            null,
            null,
            24,
            8.2,
            80000,
            false,
            41457,
            null,
            null,
            null,
            null,
            null,
            $now,
            $now
        );
        $id = $this->itemRepo->save($item);
        $item->setId($id);
        $this->sampleItem = $item;
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
    }

    public function testCatalogSearchEndpoint(): void
    {
        $emptyReq = new Psr7Request('GET', '/api/v1/media/search?q=');
        $emptyRes = $this->catalogController->search($emptyReq);
        $this->assertSame(200, $emptyRes->getStatusCode());
        $emptyData = json_decode((string)$emptyRes->getBody(), true);
        $this->assertSame([], $emptyData['items']);

        $unauthImportReq = new Psr7Request('POST', '/api/v1/media/import');
        $unauthImportRes = $this->catalogController->import($unauthImportReq);
        $this->assertSame(401, $unauthImportRes->getStatusCode());
    }

    public function testLibraryApiControllerFlow(): void
    {
        $unauthReq = new Psr7Request('GET', '/api/v1/library');
        $unauthRes = $this->libraryController->index($unauthReq);
        $this->assertSame(401, $unauthRes->getStatusCode());

        $_SESSION['user'] = ['id' => 10, 'role_id' => 4];

        $addPayload = json_encode([
            'media_item_id' => (int)$this->sampleItem->getId(),
            'status' => 'watching',
        ]);
        $addReq = new Psr7Request('POST', '/api/v1/library/add', ['Content-Type' => 'application/json'], $addPayload);
        $addRes = $this->libraryController->add($addReq);
        $this->assertSame(200, $addRes->getStatusCode());
        $addData = json_decode((string)$addRes->getBody(), true);
        $this->assertTrue($addData['success']);
        $entryId = (int)$addData['entry']['id'];

        $updatePayload = json_encode([
            'entry_id' => $entryId,
            'episodes' => 5,
            'score' => 9.0,
            'status' => 'watching',
        ]);
        $updateReq = new Psr7Request('POST', '/api/v1/library/update', ['Content-Type' => 'application/json'], $updatePayload);
        $updateRes = $this->libraryController->update($updateReq);
        $this->assertSame(200, $updateRes->getStatusCode());
        $updateData = json_decode((string)$updateRes->getBody(), true);
        $this->assertSame(5, $updateData['entry']['progress_episodes']);
        $this->assertSame(9.0, (float)$updateData['entry']['score']);

        $statsReq = new Psr7Request('GET', '/api/v1/library/stats');
        $statsRes = $this->libraryController->stats($statsReq);
        $this->assertSame(200, $statsRes->getStatusCode());

        $deletePayload = json_encode(['entry_id' => $entryId]);
        $deleteReq = new Psr7Request('POST', '/api/v1/library/delete', ['Content-Type' => 'application/json'], $deletePayload);
        $deleteRes = $this->libraryController->delete($deleteReq);
        $this->assertSame(200, $deleteRes->getStatusCode());
        $deleteData = json_decode((string)$deleteRes->getBody(), true);
        $this->assertTrue($deleteData['success']);
    }

    public function testCollectionApiControllerFlow(): void
    {
        $_SESSION['user'] = ['id' => 10, 'role_id' => 4];

        $createPayload = json_encode([
            'title' => 'Top Mecha Anime',
            'slug' => 'top-mecha-anime',
            'description' => 'Mecha ranking',
            'visibility' => 'public',
            'is_ranked' => true,
        ]);
        $createReq = new Psr7Request('POST', '/api/v1/collections/create', ['Content-Type' => 'application/json'], $createPayload);
        $createRes = $this->collectionController->create($createReq);
        $this->assertSame(200, $createRes->getStatusCode());
        $createData = json_decode((string)$createRes->getBody(), true);
        $this->assertTrue($createData['success']);
        $listId = (int)$createData['list']['id'];

        $addItemPayload = json_encode([
            'media_item_id' => (int)$this->sampleItem->getId(),
            'notes' => 'Best soundtrack',
        ]);
        $addItemReq = new Psr7Request('POST', '/api/v1/collections/' . $listId . '/items', ['Content-Type' => 'application/json'], $addItemPayload);
        $addItemReq = $addItemReq->withAttribute('id', (string)$listId);
        $addItemRes = $this->collectionController->addItem($addItemReq);
        $this->assertSame(200, $addItemRes->getStatusCode());

        $dupReq = new Psr7Request('POST', '/api/v1/collections/' . $listId . '/duplicate');
        $dupReq = $dupReq->withAttribute('id', (string)$listId);
        $dupRes = $this->collectionController->duplicate($dupReq);
        $this->assertSame(200, $dupRes->getStatusCode());
        $dupData = json_decode((string)$dupRes->getBody(), true);
        $this->assertTrue($dupData['success']);

        $delReq = new Psr7Request('POST', '/api/v1/collections/' . $listId . '/delete');
        $delReq = $delReq->withAttribute('id', (string)$listId);
        $delRes = $this->collectionController->delete($delReq);
        $this->assertSame(200, $delRes->getStatusCode());
    }

    public function testTierListAndTemplateApiControllerFlow(): void
    {
        $_SESSION['user'] = ['id' => 10, 'role_id' => 4];

        $tplPayload = json_encode([
            'title' => 'Sci-Fi Anime Tier List',
            'slug' => 'sci-fi-anime-tier-list',
            'category' => 'Anime',
            'default_tiers' => [
                ['id' => 's', 'label' => 'S', 'color' => '#ff7f7f'],
                ['id' => 'a', 'label' => 'A', 'color' => '#ffbf7f'],
            ],
            'entry_pool' => [(int)$this->sampleItem->getId()],
        ]);
        $tplReq = new Psr7Request('POST', '/api/v1/tier-templates/create', ['Content-Type' => 'application/json'], $tplPayload);
        $tplRes = $this->templateController->create($tplReq);
        $this->assertSame(200, $tplRes->getStatusCode());
        $tplData = json_decode((string)$tplRes->getBody(), true);
        $this->assertTrue($tplData['success']);
        $templateId = (int)$tplData['template']['id'];

        $submitReq = new Psr7Request('POST', '/api/v1/tier-templates/' . $templateId . '/submit');
        $submitReq = $submitReq->withAttribute('id', (string)$templateId);
        $submitRes = $this->templateController->submit($submitReq);
        $this->assertSame(200, $submitRes->getStatusCode());

        $_SESSION['user'] = ['id' => 1, 'role_id' => 1];

        $approveReq = new Psr7Request('POST', '/api/v1/tier-templates/' . $templateId . '/approve');
        $approveReq = $approveReq->withAttribute('id', (string)$templateId);
        $approveRes = $this->templateController->approve($approveReq);
        $this->assertSame(200, $approveRes->getStatusCode());

        $_SESSION['user'] = ['id' => 10, 'role_id' => 4];

        $tierListPayload = json_encode([
            'title' => 'My Sci-Fi Ranking',
            'slug' => 'my-sci-fi-ranking',
            'template_id' => $templateId,
            'visibility' => 'public',
        ]);
        $tlReq = new Psr7Request('POST', '/api/v1/tier-lists/create', ['Content-Type' => 'application/json'], $tierListPayload);
        $tlRes = $this->tierListController->create($tlReq);
        $this->assertSame(200, $tlRes->getStatusCode());
        $tlData = json_decode((string)$tlRes->getBody(), true);
        $this->assertTrue($tlData['success']);
        $tierListId = (int)$tlData['tier_list']['id'];

        $updateTlPayload = json_encode([
            'title' => 'My Sci-Fi Ranking Updated',
            'cover_entry_id' => (int)$this->sampleItem->getId(),
        ]);
        $updateTlReq = new Psr7Request('POST', '/api/v1/tier-lists/' . $tierListId . '/update', ['Content-Type' => 'application/json'], $updateTlPayload);
        $updateTlReq = $updateTlReq->withAttribute('id', (string)$tierListId);
        $updateTlRes = $this->tierListController->update($updateTlReq);
        $this->assertSame(200, $updateTlRes->getStatusCode());

        $delTlReq = new Psr7Request('POST', '/api/v1/tier-lists/' . $tierListId . '/delete');
        $delTlReq = $delTlReq->withAttribute('id', (string)$tierListId);
        $delTlRes = $this->tierListController->delete($delTlReq);
        $this->assertSame(200, $delTlRes->getStatusCode());
    }
}
