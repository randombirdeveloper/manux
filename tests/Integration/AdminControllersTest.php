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
use App\Http\Psr7Request;
use App\Search\SearchManager;
require_once __DIR__ . '/../../database/seeders/DatabaseSeeder.php';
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
        $controller = new AdminQueueController(new EntityFailedJobRepository($this->em));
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
        $controller = new AdminSearchController($this->em, $searchManager);
        $request = new Psr7Request('POST', '/admin/search/reindex');
        $response = $controller->reindex($request);

        $this->assertTrue($response->getStatusCode() === 200, 'AdminSearchController reindex should return 200 OK');
        $data = json_decode((string)$response->getBody(), true);
        $this->assertSame(__('messages.search_reindexed_success'), $data['data']['message']);
        $this->assertIsInt($data['data']['reindexed_count']);
    }

    public function testAdminSearchControllerLiveSearch(): void
    {
        $searchManager = new SearchManager();
        $controller = new AdminSearchController($this->em, $searchManager);

        $request = (new Psr7Request('GET', '/admin/search/live'))->withQueryParams(['q' => 'cat']);
        $response = $controller->liveSearch($request);

        $this->assertTrue($response->getStatusCode() === 200, 'AdminSearchController liveSearch should return 200 OK');
        $data = json_decode((string)$response->getBody(), true);
        $this->assertArrayHasKey('results', $data['data']);
        $this->assertIsArray($data['data']['results']);
        $this->assertNotEmpty($data['data']['results']);
        $this->assertSame('module', $data['data']['results'][0]['type']);
    }

    public function testAdminLogControllerLogs(): void
    {
        $controller = new AdminLogController();
        $request = new Psr7Request('GET', '/admin/logs');
        $response = $controller->logs($request);

        $this->assertTrue($response->getStatusCode() === 200, 'AdminLogController logs should return 200 OK');
        $data = json_decode((string)$response->getBody(), true);
        $this->assertArrayHasKey('logs', $data['data']);
        $this->assertIsArray($data['data']['logs']);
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

        $controller = new AdminAuditController($this->em);
        $request = new Psr7Request('GET', '/admin/audit', ['Accept' => 'application/json']);
        $response = $controller->index($request);

        $this->assertTrue($response->getStatusCode() === 200, 'AdminAuditController index should return 200 OK');
        $data = json_decode((string)$response->getBody(), true);
        $this->assertArrayHasKey('data', $data['data']);
        $this->assertNotEmpty($data['data']['data']);
        $this->assertSame('USER_ROLE_CHANGED', $data['data']['data'][0]['action']);
    }
}
