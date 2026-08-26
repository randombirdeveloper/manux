<?php

declare(strict_types=1);

namespace Tests\Unit;


use PHPUnit\Framework\TestCase;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\AuditLog;
use App\Http\Controllers\Admin\AdminAuditController;
use App\Http\Controllers\Admin\AdminLogController;
use App\Http\Controllers\Admin\AdminQueueController;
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
        $controller = new AdminQueueController($this->em);
        $request = new Psr7Request('GET', '/admin/queue/stats');
        $response = $controller->stats($request);

        assert($response->getStatusCode() === 200, 'AdminQueueController should return 200 OK');
        $data = json_decode((string)$response->getBody(), true);
        assert(isset($data['queue']), 'Response should contain queue key');
        assert(isset($data['failed_jobs_count']), 'Response should contain failed_jobs_count key');
        assert($data['status'] === 'active', 'Queue status should be active');
    }

    public function testAdminSearchControllerReindex(): void
    {
        $searchManager = new SearchManager();
        $controller = new AdminSearchController($this->em, $searchManager);
        $request = new Psr7Request('POST', '/admin/search/reindex');
        $response = $controller->reindex($request);

        assert($response->getStatusCode() === 200, 'AdminSearchController reindex should return 200 OK');
        $data = json_decode((string)$response->getBody(), true);
        assert($data['message'] === 'Search index rebuilt successfully');
        assert(is_int($data['reindexed_count']), 'Reindexed count should be integer');
        assert($data['reindexed_count'] > 0, 'Reindexed count should be greater than zero after seeding');
    }

    public function testAdminSearchControllerLiveSearch(): void
    {
        $searchManager = new SearchManager();
        $controller = new AdminSearchController($this->em, $searchManager);

        $request = new Psr7Request('GET', '/admin/search/live', [], '', [], ['q' => 'cat']);
        $response = $controller->liveSearch($request);

        assert($response->getStatusCode() === 200, 'AdminSearchController liveSearch should return 200 OK');
        $data = json_decode((string)$response->getBody(), true);
        assert(isset($data['results']), 'Response should contain results key');
        assert(is_array($data['results']), 'Results should be an array');
        assert(count($data['results']) > 0, 'Searching "cat" should match Categories module');
        assert($data['results'][0]['title'] === 'Categories', 'First match should be Categories');
    }

    public function testAdminLogControllerLogs(): void
    {
        $controller = new AdminLogController();
        $request = new Psr7Request('GET', '/admin/logs');
        $response = $controller->logs($request);

        assert($response->getStatusCode() === 200, 'AdminLogController logs should return 200 OK');
        $data = json_decode((string)$response->getBody(), true);
        assert(isset($data['logs']), 'Response should contain logs array');
        assert(is_array($data['logs']), 'Logs should be array');
    }

    public function testAdminAuditControllerIndex(): void
    {
        // Add sample audit log entry to database
        $log = new AuditLog();
        $log->user_id = 1;
        $log->action = 'USER_ROLE_CHANGED';
        $log->entity_type = 'User';
        $log->entity_id = '2';
        $log->details = json_encode(['old' => 'member', 'new' => 'moderator']);
        $log->created_at = date('Y-m-d H:i:s');
        $this->em->save($log);

        $controller = new AdminAuditController($this->em);
        $request = new Psr7Request('GET', '/admin/audit');
        $response = $controller->index($request);

        assert($response->getStatusCode() === 200, 'AdminAuditController index should return 200 OK');
        $data = json_decode((string)$response->getBody(), true);
        assert(isset($data['data']), 'Response should contain data array');
        assert(count($data['data']) > 0, 'Audit log items should contain at least 1 record');
        assert($data['data'][0]['action'] === 'USER_ROLE_CHANGED');
    }
}
