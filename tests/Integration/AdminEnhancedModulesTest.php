<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Application\Contracts\AnnouncementRepositoryInterface;
use App\Application\Contracts\EntityStoreInterface;
use App\Application\Contracts\FirewallManagerInterface;
use App\Application\Contracts\MaintenanceManagerInterface;
use App\Application\Contracts\MediaManagerInterface;
use App\Application\Contracts\SpotlightSearchProviderInterface;
use App\Application\Contracts\SystemMetricsProviderInterface;
use App\Core\Container;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Http\Controllers\Admin\AdminAnnouncementController;
use App\Http\Controllers\Admin\AdminMailTestController;
use App\Http\Controllers\Admin\AdminMaintenanceController;
use App\Http\Controllers\Admin\AdminMediaController;
use App\Http\Controllers\Admin\AdminSecurityCenterController;
use App\Http\Controllers\Admin\AdminSystemController;
use App\Http\Controllers\Api\V1\SpotlightApiController;
use App\Http\Middlewares\QueryLoggerMiddleware;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;
use App\Infrastructure\Persistence\EntityManagerSettingsRepository;
use App\Infrastructure\Services\DefaultAnnouncementRepository;
use App\Infrastructure\Services\DefaultFirewallManager;
use App\Infrastructure\Services\DefaultMaintenanceManager;
use App\Infrastructure\Services\DefaultMediaManager;
use App\Infrastructure\Services\DefaultSpotlightSearchProvider;
use App\Infrastructure\Services\DefaultSystemMetricsProvider;
use App\Modules\Operations\Domain\Repository\SettingsRepositoryInterface;
use App\Notifications\Drivers\DisabledMailer;
use App\Settings\SettingsSchemaManager;
use App\Table\TableBuilder;
use App\View\TemplateEngine;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class AdminEnhancedModulesTest extends TestCase
{
    private Connection $connection;
    private Container $container;

    protected function setUp(): void
    {
        SettingsSchemaManager::$dbCache = null;
        $this->connection = new Connection(['driver' => 'memory']);
        $runner = new MigrationRunner($this->connection);
        $runner->runUp();

        $this->container = new Container();
        Container::setInstance($this->container);

        $translator = new Translator(dirname(__DIR__, 2) . '/lang');
        $templateEngine = new TemplateEngine();
        $em = new EntityManager($this->connection);
        $settingsRepo = new EntityManagerSettingsRepository($em);
        $settings = new SettingsSchemaManager($settingsRepo);

        $this->container->instance(Connection::class, $this->connection);
        $this->container->instance(EntityManager::class, $em);
        $this->container->instance(EntityStoreInterface::class, $em);
        $this->container->instance(SettingsRepositoryInterface::class, $settingsRepo);
        $this->container->instance(SettingsSchemaManager::class, $settings);
        $this->container->instance(Translator::class, $translator);
        $this->container->instance(TemplateEngine::class, $templateEngine);

        $this->container->instance(SystemMetricsProviderInterface::class, new DefaultSystemMetricsProvider($this->connection));
        $this->container->instance(FirewallManagerInterface::class, new DefaultFirewallManager($this->connection, $translator));
        $this->container->instance(MaintenanceManagerInterface::class, new DefaultMaintenanceManager($this->connection, $settings, $em));
        $this->container->instance(MediaManagerInterface::class, new DefaultMediaManager($this->connection));
        $this->container->instance(AnnouncementRepositoryInterface::class, new DefaultAnnouncementRepository($this->connection));
        $this->container->instance(SpotlightSearchProviderInterface::class, new DefaultSpotlightSearchProvider($this->connection, $translator));
    }

    public function testSystemControllerRendersHtmlAndJson(): void
    {
        $translator = new Translator(dirname(__DIR__, 2) . '/lang');
        $controller = new AdminSystemController(
            new DefaultSystemMetricsProvider($this->connection),
            new AdminResponder(new TemplateEngine(), $translator),
            $translator
        );

        $htmlReq = new Psr7Request('GET', route_path('admin.system'), ['Accept' => 'text/html']);
        $htmlRes = $controller->index($htmlReq);
        self::assertSame(200, $htmlRes->getStatusCode());
        self::assertStringContainsString('text/html', $htmlRes->getHeaderLine('Content-Type'));

        $jsonReq = new Psr7Request('GET', route_path('admin.system'), ['Accept' => 'application/json']);
        $jsonRes = $controller->index($jsonReq);
        self::assertSame(200, $jsonRes->getStatusCode());
        $payload = json_decode((string)$jsonRes->getBody(), true);
        self::assertIsArray($payload);
        $data = $payload['data'] ?? $payload;
        self::assertArrayHasKey('php_version', $data);
        self::assertArrayHasKey('database_driver', $data);
    }

    public function testSpotlightSearchUsesDatabaseFilteringForCategoryDescriptions(): void
    {
        $pdo = $this->connection->getPdo();
        $statement = $pdo->prepare('INSERT INTO categories (name, slug, description, created_at, updated_at) VALUES (:name, :slug, :description, :created_at, :updated_at)');
        self::assertNotFalse($statement);
        $statement->execute([
            'name' => 'Architecture',
            'slug' => 'architecture-search-contract',
            'description' => 'bounded-context-search-marker',
            'created_at' => '2026-09-02 00:00:00',
            'updated_at' => '2026-09-02 00:00:00',
        ]);

        $provider = new DefaultSpotlightSearchProvider($this->connection, $this->container->get(Translator::class));
        $results = $provider->search('bounded-context-search-marker');

        self::assertNotEmpty($results);
        self::assertSame('category', $results[0]['type']);
        self::assertSame('Architecture', $results[0]['title']);
    }

    public function testSecurityCenterBanAndUnbanFlow(): void
    {
        $translator = new Translator(dirname(__DIR__, 2) . '/lang');
        $controller = new AdminSecurityCenterController(
            new \App\Application\Admin\Security\SecurityService(new \App\Infrastructure\Services\DefaultFirewallManager($this->connection)),
            new AdminResponder(new TemplateEngine(), $translator),
            $translator
        );

        $banReq = new Psr7Request('POST', route_path('admin.security.ban'), ['Content-Type' => 'application/x-www-form-urlencoded'], 'ip_address=192.168.10.50&reason=SpamBot');
        $banRes = $controller->ban($banReq);
        self::assertSame(302, $banRes->getStatusCode());

        $jsonReq = new Psr7Request('GET', route_path('admin.security'), ['Accept' => 'application/json']);
        $jsonRes = $controller->index($jsonReq);
        $payload = json_decode((string)$jsonRes->getBody(), true);
        self::assertIsArray($payload);
        $data = $payload['data'] ?? $payload;
        self::assertNotEmpty($data['banned_ips']);

        $bannedId = (int)$data['banned_ips'][0]['id'];
        $unbanReq = new Psr7Request('POST', route_path('admin.security.unban', ['id' => $bannedId]));
        $unbanRes = $controller->unban($unbanReq, $bannedId);
        self::assertSame(302, $unbanRes->getStatusCode());
    }

    public function testMaintenanceControllerOperations(): void
    {
        $translator = new Translator(dirname(__DIR__, 2) . '/lang');
        $controller = new AdminMaintenanceController(
            $this->container->get(MaintenanceManagerInterface::class),
            new AdminResponder(new TemplateEngine(), $translator),
            $translator
        );

        $cacheReq = new Psr7Request('POST', route_path('admin.maintenance.cache'));
        $cacheRes = $controller->clearCache($cacheReq);
        self::assertSame(302, $cacheRes->getStatusCode());

        $toggleReq = new Psr7Request('POST', route_path('admin.maintenance.toggle'), ['Content-Type' => 'application/x-www-form-urlencoded'], 'maintenance_mode=1&maintenance_message=Upgrading&maintenance_allowed_ips=127.0.0.1');
        $toggleRes = $controller->toggleMaintenance($toggleReq);
        self::assertSame(302, $toggleRes->getStatusCode());

        $jsonReq = new Psr7Request('GET', route_path('admin.maintenance'), ['Accept' => 'application/json']);
        $jsonRes = $controller->index($jsonReq);
        $payload = json_decode((string)$jsonRes->getBody(), true);
        self::assertIsArray($payload);
        $data = $payload['data'] ?? $payload;
        self::assertTrue($data['maintenance_active']);
        self::assertSame('Upgrading', $data['maintenance_message']);

        $optReq = new Psr7Request('POST', route_path('admin.maintenance.optimize'));
        $optRes = $controller->optimizeDb($optReq);
        self::assertSame(302, $optRes->getStatusCode());

        $pruneReq = new Psr7Request('POST', route_path('admin.maintenance.prune'), ['Content-Type' => 'application/x-www-form-urlencoded'], 'type=audit_logs');
        $pruneRes = $controller->pruneData($pruneReq);
        self::assertSame(302, $pruneRes->getStatusCode());
    }

    public function testMediaControllerOperations(): void
    {
        $tmpDir = dirname(__DIR__, 2) . '/storage/framework/testing/media_test';
        if (!is_dir($tmpDir)) {
            mkdir($tmpDir, 0755, true);
        }
        file_put_contents($tmpDir . '/test_sample.png', 'fake_image_content');

        $mediaManager = new DefaultMediaManager($this->connection, $tmpDir);
        $translator = new Translator(dirname(__DIR__, 2) . '/lang');
        $controller = new AdminMediaController(
            new \App\Application\Admin\Media\MediaAdminService($mediaManager),
            new AdminResponder(new TemplateEngine(), $translator),
            $translator
        );

        $indexReq = new Psr7Request('GET', route_path('admin.media'), ['Accept' => 'application/json']);
        $indexRes = $controller->index($indexReq);
        self::assertSame(200, $indexRes->getStatusCode());
        $payload = json_decode((string)$indexRes->getBody(), true);
        $data = $payload['data'] ?? $payload;
        self::assertGreaterThanOrEqual(1, $data['total_files']);

        $cleanReq = new Psr7Request('POST', route_path('admin.media.clean'));
        $cleanRes = $controller->cleanOrphans($cleanReq);
        self::assertSame(302, $cleanRes->getStatusCode());

        if (is_dir($tmpDir)) {
            @unlink($tmpDir . '/test_sample.png');
            @rmdir($tmpDir);
        }
    }

    public function testAnnouncementControllerCrud(): void
    {
        $translator = new Translator(dirname(__DIR__, 2) . '/lang');
        $controller = new AdminAnnouncementController(
            new \App\Application\Admin\Announcements\AnnouncementService(new DefaultAnnouncementRepository($this->connection)),
            new AdminResponder(new TemplateEngine(), $translator),
            $translator
        );

        $createReq = new Psr7Request('POST', route_path('admin.announcements.create'), ['Content-Type' => 'application/x-www-form-urlencoded'], 'title=ServerMaintenance&content=Tonightatmidnight&type=warning&target_audience=all&is_active=1');
        $createRes = $controller->create($createReq);
        self::assertSame(302, $createRes->getStatusCode());

        $jsonReq = new Psr7Request('GET', route_path('admin.announcements'), ['Accept' => 'application/json']);
        $jsonRes = $controller->index($jsonReq);
        $payload = json_decode((string)$jsonRes->getBody(), true);
        self::assertIsArray($payload);
        $data = $payload['data'] ?? $payload;
        self::assertNotEmpty($data['announcements']);

        $announcementId = (int)$data['announcements'][0]['id'];
        $deleteReq = new Psr7Request('POST', route_path('admin.announcements.delete', ['id' => $announcementId]));
        $deleteRes = $controller->delete($deleteReq, $announcementId);
        self::assertSame(302, $deleteRes->getStatusCode());
    }

    public function testMailTestControllerDispatch(): void
    {
        $translator = new Translator(dirname(__DIR__, 2) . '/lang');
        $controller = new AdminMailTestController(
            new \App\Application\Admin\Mail\MailTestService(new DisabledMailer()),
            new AdminResponder(new TemplateEngine(), $translator),
            $translator
        );

        $indexReq = new Psr7Request('GET', route_path('admin.mail_test'), ['Accept' => 'application/json']);
        $indexRes = $controller->index($indexReq);
        self::assertSame(200, $indexRes->getStatusCode());

        $sendReq = new Psr7Request('POST', route_path('admin.mail_test.send'), ['Content-Type' => 'application/x-www-form-urlencoded'], 'recipient=test@example.com&subject=Hello&body=World');
        $sendRes = $controller->sendTest($sendReq);
        self::assertSame(302, $sendRes->getStatusCode());
    }

    public function testSpotlightSearchController(): void
    {
        $controller = new SpotlightApiController();

        $req = new Psr7Request('GET', route_path('api.admin.spotlight') . '?q=settings');
        $res = $controller->search($req);
        self::assertSame(200, $res->getStatusCode());
        $payload = json_decode((string)$res->getBody(), true);
        self::assertIsArray($payload);
        $data = $payload['data'] ?? $payload;
        self::assertNotEmpty($data['results']);
    }

    public function testTableBuilderExportCsvAndJson(): void
    {
        $table = TableBuilder::create()
            ->addColumn('id', 'ID')
            ->addColumn('name', 'Name')
            ->setRows([
                ['id' => 1, 'name' => 'Alice'],
                ['id' => 2, 'name' => 'Bob'],
            ]);

        $csv = $table->toCsv();
        self::assertStringContainsString('ID,Name', $csv);
        self::assertStringContainsString('1,Alice', $csv);
        self::assertStringContainsString('2,Bob', $csv);

        $json = $table->toJson();
        $decoded = json_decode($json, true);
        self::assertIsArray($decoded);
        self::assertCount(2, $decoded);
        self::assertSame('Alice', $decoded[0]['name']);
    }

    public function testQueryLoggerMiddlewareAttachesHeadersInDebugMode(): void
    {
        $_ENV['APP_DEBUG'] = 'true';
        $middleware = new QueryLoggerMiddleware();

        $request = new Psr7Request('GET', '/');
        $handler = new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Psr7Response(200, ['Content-Type' => 'text/plain'], 'OK');
            }
        };

        $response = $middleware->process($request, $handler);
        self::assertTrue($response->hasHeader('X-Debug-Execution-Time'));
        self::assertTrue($response->hasHeader('X-Debug-Memory-Usage'));
    }

    protected function tearDown(): void
    {
        $settings = new \App\Settings\SettingsSchemaManager();
        $settings->updateSetting('maintenance_mode', '0');
        \App\Settings\SettingsSchemaManager::$dbCache = null;
        Container::setInstance(null);
        parent::tearDown();
    }
}
