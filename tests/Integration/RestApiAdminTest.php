<?php

declare(strict_types=1);

namespace Tests\Integration;


use PHPUnit\Framework\TestCase;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Api\V1\ThreadApiController;
use App\Http\Psr7Request;
use App\Cqrs\CommandBus;
use App\I18n\Translator;
use Tests\Fixtures\PrincipalAuthorizationFake;
\App\Core\FileLoader::requireOnce('database.seeder');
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
        $controller = new ThreadApiController(
            new \App\Infrastructure\Persistence\EntityManagerThreadRepository($this->em),
            app(\App\Shared\Application\Bus\CommandBusInterface::class),
            new Translator(),
            new PrincipalAuthorizationFake([1 => 1], [1 => ['thread.create']])
        );

        
        $request = new Psr7Request('GET', route_path('api.v1.post.threads'));
        $response = $controller->index($request);

        self::assertSame(200, $response->getStatusCode());

        
        $postBody = json_encode([
            'category_id' => 1,
            'user_id' => 1,
            'title' => 'REST API Integration Thread',
            'content' => 'Content created via REST API v1 endpoint.',
        ]);

        $createRequest = (new Psr7Request('POST', route_path('api.v1.post.threads'), [], $postBody))->withAttribute('auth_user_id', 1);
        $createResponse = $controller->store($createRequest);

        self::assertSame(201, $createResponse->getStatusCode());
    }

    public function testAdminDashboardControllerStats(): void
    {
        $translator = new Translator();
        $controller = new AdminDashboardController(
            new \App\Application\Admin\Dashboard\DashboardQueryService(
                new \App\Infrastructure\Persistence\EntityManagerUserRepository($this->em),
                new \App\Infrastructure\Persistence\EntityManagerThreadRepository($this->em),
                new \App\Infrastructure\Persistence\EntityManagerPostRepository($this->em),
                new \App\Infrastructure\Persistence\EntityReportRepository($this->em)
            ),
            new \App\Http\Responders\AdminResponder(new \App\View\TemplateEngine(), $translator),
            $translator
        );
        $request = new Psr7Request('GET', '/admin/stats');
        $response = $controller->stats($request);

        self::assertSame(200, $response->getStatusCode());

        $body = (string)$response->getBody();
        self::assertStringContainsString('metrics', $body);
    }
}
