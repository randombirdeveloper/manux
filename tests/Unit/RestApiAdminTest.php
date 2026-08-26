<?php

declare(strict_types=1);

namespace Tests\Unit;


use PHPUnit\Framework\TestCase;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Api\V1\ThreadApiController;
use App\Http\Psr7Request;
require_once __DIR__ . '/../../database/seeders/DatabaseSeeder.php';
use Database\Seeders\DatabaseSeeder;

class RestApiAdminTest extends TestCase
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

    public function testThreadApiControllerIndexAndStore(): void
    {
        $controller = new ThreadApiController($this->em);

        // 1. GET /api/v1/threads
        $request = new Psr7Request('GET', '/api/v1/threads');
        $response = $controller->index($request);

        if ($response->getStatusCode() !== 200) {
            throw new \Exception('ThreadApiController index failed with status ' . $response->getStatusCode());
        }

        // 2. POST /api/v1/threads
        $postBody = json_encode([
            'category_id' => 1,
            'user_id' => 1,
            'title' => 'REST API Integration Thread',
            'content' => 'Content created via REST API v1 endpoint.',
        ]);

        $createRequest = new Psr7Request('POST', '/api/v1/threads', [], $postBody);
        $createResponse = $controller->store($createRequest);

        if ($createResponse->getStatusCode() !== 201) {
            throw new \Exception('ThreadApiController store failed with status ' . $createResponse->getStatusCode());
        }
    }

    public function testAdminDashboardControllerStats(): void
    {
        $controller = new AdminDashboardController($this->em);
        $request = new Psr7Request('GET', '/admin/stats');
        $response = $controller->stats($request);

        if ($response->getStatusCode() !== 200) {
            throw new \Exception('AdminDashboardController stats failed with status ' . $response->getStatusCode());
        }

        $body = (string)$response->getBody();
        if (!str_contains($body, 'metrics')) {
            throw new \Exception('AdminDashboardController response missing metrics data');
        }
    }
}
