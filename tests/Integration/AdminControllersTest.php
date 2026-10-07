<?php

declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\AuditLog;
use App\Http\Controllers\Admin\AdminAuditController;
use App\Http\Controllers\Admin\AdminLogController;
use App\Http\Controllers\Admin\AdminQueueController;
use App\Infrastructure\Persistence\EntityFailedJobRepository;
use App\Http\Controllers\Admin\AdminSearchController;
use App\Application\Contracts\SpotlightSearchProviderInterface;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;
use App\Http\Psr7Request;
use App\Search\SearchManager;
use App\View\TemplateEngine;

\App\Core\FileLoader::requireOnce('database.seeder');
use Database\Seeders\DatabaseSeeder;

final class AdminControllersTest extends TestCase
{
    private Connection $connection;
    private EntityManager $em;

    public function setUp(): void
    {
        $this->connection = new Connection(['driver' => 'memory']);
        $this->em = new EntityManager($this->connection);
        $runner = new MigrationRunner($this->connection);
        $runner->runUp();

        $seeder = new DatabaseSeeder();
        $seeder->run($this->em);
    }

    public function testAdminQueueControllerStats(): void
    {
        $translator = new Translator();
        $controller = new AdminQueueController(
            new \App\Application\Admin\Queue\QueueAdminService(new EntityFailedJobRepository($this->em)),
            new AdminResponder(new TemplateEngine(), $translator),
            $translator
        );
        $request = new Psr7Request('GET', '/admin/queue/stats');
        $response = $controller->stats($request);

        $this->assertTrue($response->getStatusCode() === 200, 'AdminQueueController should return 200 OK');
        $data = json_decode((string)$response->getBody(), true);
        $this->assertArrayHasKey('queue', $data['data']);
        $this->assertArrayHasKey('failed_jobs_count', $data['data']);
        $this->assertSame('active', $data['data']['status']);
    }

    public function testAdminSearchControllerReindex(): void
    {
        $searchManager = new SearchManager();
        $controller = $this->createSearchController($searchManager);
        $request = new Psr7Request('POST', route_path('admin.search.reindex'));
        $response = $controller->reindex($request);

        $this->assertTrue($response->getStatusCode() === 200, 'AdminSearchController reindex should return 200 OK');
        $rawJson = json_decode((string)$response->getBody(), true);
        $data = $rawJson['data'] ?? $rawJson;
        $this->assertSame(__('messages.search_reindexed_success'), $data['message']);
        $this->assertIsInt($data['reindexed_count']);
    }

    public function testAdminSearchControllerLiveSearch(): void
    {
        $searchManager = new SearchManager();
        $controller = $this->createSearchController($searchManager);

        $request = (new Psr7Request('GET', route_path('admin.search.live')))->withQueryParams(['q' => 'cat']);
        $response = $controller->liveSearch($request);

        $this->assertTrue($response->getStatusCode() === 200, 'AdminSearchController liveSearch should return 200 OK');
        $rawJson = json_decode((string)$response->getBody(), true);
        $data = $rawJson['data'] ?? $rawJson;
        $this->assertArrayHasKey('results', $data);
        $this->assertIsArray($data['results']);
        $this->assertNotEmpty($data['results']);
        $this->assertSame('module', $data['results'][0]['type']);
    }

    private function createSearchController(SearchManager $searchManager): AdminSearchController
    {
        $translator = new Translator();
        $provider = new class () implements SpotlightSearchProviderInterface {
            public function search(string $query): array
            {
                return [['type' => 'module', 'category' => '', 'title' => '', 'url' => '', 'icon' => 'fa-link']];
            }
        };

        $searchService = new \App\Application\Admin\Search\AdminSearchService(
            new \App\Infrastructure\Persistence\EntityManagerThreadRepository($this->em),
            new \App\Infrastructure\Persistence\EntityManagerPostRepository($this->em),
            $searchManager,
            $provider
        );

        return new AdminSearchController(
            $searchService,
            new AdminResponder(new TemplateEngine(), $translator),
            $translator
        );
    }

    public function testAdminLogControllerLogs(): void
    {
        $controller = app(AdminLogController::class);
        $request = new Psr7Request('GET', route_path('admin.logs'));
        $response = $controller->logs($request);

        $this->assertTrue($response->getStatusCode() === 200, 'AdminLogController logs should return 200 OK');
        $rawJson = json_decode((string)$response->getBody(), true);
        $data = $rawJson['data'] ?? $rawJson;
        $this->assertArrayHasKey('logs', $data);
        $this->assertIsArray($data['logs']);
    }

    public function testAdminAuditControllerIndex(): void
    {
        $log = new AuditLog();
        $log->user_id = 1;
        $log->action = 'USER_ROLE_CHANGED';
        $log->entity_type = 'User';
        $log->entity_id = '2';
        $log->changes_json = (string)json_encode(['old' => 'member', 'new' => 'moderator']);
        $log->created_at = date('Y-m-d H:i:s');
        $this->em->save($log);

        $auditService = new \App\Application\Admin\Audit\AuditQueryService(new \App\Infrastructure\Persistence\EntityManagerAuditLogRepository($this->em));
        $translator = new Translator();
        $controller = new AdminAuditController(
            $auditService,
            new AdminResponder(new TemplateEngine(), $translator),
            $translator
        );
        $request = new Psr7Request('GET', route_path('admin.audit'), ['Accept' => 'application/json']);
        $response = $controller->index($request);

        $this->assertTrue($response->getStatusCode() === 200, 'AdminAuditController index should return 200 OK');
        $rawJson = json_decode((string)$response->getBody(), true);
        $data = $rawJson['data'] ?? $rawJson;
        $this->assertArrayHasKey('data', $data);
        $this->assertNotEmpty($data['data']);
        $this->assertSame('USER_ROLE_CHANGED', $data['data'][0]['action']);
    }
}
