<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Core\Container;
use App\Core\Routing\RouteCatalog;
use App\Core\Routing\RouteDefinition;
use App\Exceptions\ForbiddenException;
use App\Http\Psr7Request;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;
use App\Modules\Migration\Application\Service\LowDowntimeDeltaPipeline;
use App\Modules\Migration\Application\Service\MigrationOrchestrator;
use App\Modules\Migration\Application\Service\OneOffMigrationPipeline;
use App\Modules\Migration\Application\Service\PluginMatcherService;
use App\Modules\Migration\Application\Service\PluginQuarantineService;
use App\Modules\Migration\Application\Service\RollbackService;
use App\Modules\Migration\Application\Service\ValidationGateService;
use App\Modules\Migration\Domain\Contract\MigrationArtifactRepositoryInterface;
use App\Modules\Migration\Domain\Contract\MigrationIdMapRepositoryInterface;
use App\Modules\Migration\Domain\Contract\MigrationIssueRepositoryInterface;
use App\Modules\Migration\Domain\Contract\MigrationRunRepositoryInterface;
use App\Modules\Migration\Domain\Contract\MigrationStepRepositoryInterface;
use App\Modules\Migration\Domain\Model\MigrationRun;
use App\Modules\Migration\Infrastructure\Http\Controllers\Api\MigrationApiController;
use App\Modules\Migration\Infrastructure\Http\Controllers\Web\AdminMigrationWebController;
use App\Modules\Migration\Infrastructure\Source\ScratchDatabaseManager;
use PHPUnit\Framework\TestCase;

final class AdminMigrationWizardTest extends TestCase
{
    private MigrationOrchestrator $orchestrator;
    private MigrationRunRepositoryInterface $runRepo;
    private MigrationStepRepositoryInterface $stepRepo;
    private MigrationIdMapRepositoryInterface $idMapper;
    private MigrationIssueRepositoryInterface $issueRepo;
    private MigrationArtifactRepositoryInterface $artifactRepo;
    private AdminMigrationWebController $webController;
    private MigrationApiController $apiController;

    protected function setUp(): void
    {
        parent::setUp();

        $catalog = RouteCatalog::getDefaultInstance();
        $webRoutes = \App\Core\FileLoader::load('routes.migration.web');
        foreach ($webRoutes as $routeDef) {
            $name = (string)$routeDef['name'];
            if (!$catalog->has($name)) {
                $catalog->register(RouteDefinition::fromArray($routeDef));
            }
        }

        $this->runRepo = $this->createMock(MigrationRunRepositoryInterface::class);
        $this->stepRepo = $this->createMock(MigrationStepRepositoryInterface::class);
        $this->idMapper = $this->createMock(MigrationIdMapRepositoryInterface::class);
        $this->issueRepo = $this->createMock(MigrationIssueRepositoryInterface::class);
        $this->artifactRepo = $this->createMock(MigrationArtifactRepositoryInterface::class);

        $pipeline = new OneOffMigrationPipeline($this->runRepo, $this->stepRepo, $this->idMapper, $this->issueRepo);
        $deltaPipeline = new LowDowntimeDeltaPipeline($this->runRepo, $this->stepRepo, $this->idMapper, $this->issueRepo, $pipeline);
        $validationGate = new ValidationGateService($this->runRepo, $this->idMapper, $this->issueRepo, $this->artifactRepo);
        $rollbackService = new RollbackService($this->runRepo, $this->idMapper, $this->stepRepo, $this->artifactRepo);
        $pluginMatcher = new PluginMatcherService();
        $quarantineService = new PluginQuarantineService($this->artifactRepo);
        $scratchDb = new ScratchDatabaseManager();

        $this->orchestrator = new MigrationOrchestrator(
            $this->runRepo,
            $this->stepRepo,
            $this->idMapper,
            $this->issueRepo,
            $pipeline,
            $deltaPipeline,
            $validationGate,
            $rollbackService,
            $pluginMatcher,
            $quarantineService,
            $scratchDb
        );

        $container = Container::getInstance();
        $translator = $container->has(Translator::class) ? $container->get(Translator::class) : new Translator('tr', 'tr');
        $responder = new AdminResponder(new \App\View\TemplateEngine(), $translator);

        $this->webController = new AdminMigrationWebController(
            $this->orchestrator,
            $this->runRepo,
            $this->issueRepo,
            $this->artifactRepo,
            $responder,
            $translator
        );

        $this->apiController = new MigrationApiController($this->orchestrator);

        $_SESSION = [
            'user_id' => 1,
            'is_admin' => 1,
            'user' => ['is_admin' => 1],
        ];
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        $_SESSION = [];
    }

    public function testIndexRendersSuccessfully(): void
    {
        $this->runRepo->method('listAll')->willReturn([]);

        $request = new Psr7Request('GET', '/admin/migration');
        $response = $this->webController->index($request);

        $this->assertSame(200, $response->getStatusCode());
        $body = (string)$response->getBody();
        $this->assertNotEmpty($body);
    }

    public function testWizardRendersSuccessfully(): void
    {
        $request = new Psr7Request('GET', '/admin/migration/wizard');
        $response = $this->webController->wizard($request);

        $this->assertSame(200, $response->getStatusCode());
        $body = (string)$response->getBody();
        $this->assertNotEmpty($body);
    }

    public function testReportRedirectsWhenRunNotFound(): void
    {
        $this->runRepo->method('findByUuid')->willReturn(null);

        $request = new Psr7Request('GET', '/admin/migration/report?uuid=non-existent');
        $response = $this->webController->report($request);

        $this->assertSame(302, $response->getStatusCode());
    }

    public function testReportRendersWhenRunExists(): void
    {
        $run = new MigrationRun([
            'uuid' => 'run-feat-1',
            'source_platform' => 'xenforo',
            'status' => 'completed',
        ]);
        $this->runRepo->method('findByUuid')->willReturn($run);
        $this->issueRepo->method('listByRun')->willReturn([]);
        $this->artifactRepo->method('listByRun')->willReturn([]);
        $this->stepRepo->method('listByRun')->willReturn([]);

        $request = new Psr7Request('GET', '/admin/migration/report?uuid=run-feat-1');
        $response = $this->webController->report($request, 'run-feat-1');

        $this->assertSame(200, $response->getStatusCode());
    }

    public function testApiNonAdminForbidden(): void
    {
        $_SESSION = [
            'user_id' => 999,
            'is_admin' => 0,
            'user' => ['is_admin' => 0],
        ];

        $request = new Psr7Request('POST', '/api/v1/migration/runs');

        $this->expectException(ForbiddenException::class);
        $this->apiController->createRun($request);
    }

    public function testApiCreateRun(): void
    {
        $this->runRepo->method('findLatestActiveByTenant')->willReturn(null);

        $payload = json_encode([
            'tenant_id' => 1,
            'platform' => 'mybb',
            'mode' => 'one_off',
            'connection_type' => 'direct_db',
            'source_config' => ['host' => '127.0.0.1'],
        ]);

        $request = new Psr7Request('POST', '/api/v1/migration/runs', ['Content-Type' => 'application/json'], (string)$payload);
        $response = $this->apiController->createRun($request);

        $this->assertSame(201, $response->getStatusCode());
        $data = json_decode((string)$response->getBody(), true);
        $this->assertSame('draft', $data['data']['status']);
    }

    public function testApiGetStatus(): void
    {
        $run = new MigrationRun([
            'uuid' => 'run-api-status',
            'source_platform' => 'mybb',
            'status' => 'in_progress',
        ]);
        $this->runRepo->method('findByUuid')->willReturn($run);
        $this->stepRepo->method('listByRun')->willReturn([]);
        $this->issueRepo->method('listByRun')->willReturn([]);

        $request = new Psr7Request('GET', '/api/v1/migration/runs/run-api-status/status');
        $response = $this->apiController->getStatus($request, ['uuid' => 'run-api-status']);

        $this->assertSame(200, $response->getStatusCode());
        $data = json_decode((string)$response->getBody(), true);
        $this->assertSame('in_progress', $data['data']['run']['status']);
    }

    public function testApiValidateRun(): void
    {
        $run = new MigrationRun([
            'uuid' => 'run-val-1',
            'source_platform' => 'mybb',
            'status' => 'ready_for_cutover',
        ]);
        $this->runRepo->method('findByUuid')->willReturn($run);
        $this->idMapper->method('countByEntityType')->willReturn(10);
        $this->issueRepo->method('countCritical')->willReturn(0);
        $this->issueRepo->method('countWarnings')->willReturn(0);

        $request = new Psr7Request('POST', '/api/v1/migration/runs/run-val-1/validate');
        $response = $this->apiController->validateRun($request, ['uuid' => 'run-val-1']);

        $this->assertSame(200, $response->getStatusCode());
        $data = json_decode((string)$response->getBody(), true);
        $this->assertTrue($data['data']['passed']);
    }

    public function testApiCutover(): void
    {
        $run = new MigrationRun([
            'uuid' => 'run-cut-1',
            'source_platform' => 'mybb',
            'status' => 'ready_for_cutover',
        ]);
        $this->runRepo->method('findByUuid')->willReturn($run);
        $this->idMapper->method('countByEntityType')->willReturn(10);
        $this->issueRepo->method('countCritical')->willReturn(0);
        $this->issueRepo->method('countWarnings')->willReturn(0);

        $request = new Psr7Request('POST', '/api/v1/migration/runs/run-cut-1/cutover');
        $response = $this->apiController->cutover($request, ['uuid' => 'run-cut-1']);

        $this->assertSame(200, $response->getStatusCode());
        $data = json_decode((string)$response->getBody(), true);
        $this->assertFalse($data['data']['ready']);
    }

    public function testApiRollback(): void
    {
        $run = new MigrationRun([
            'uuid' => 'run-rb-1',
            'tenant_id' => 1,
            'source_platform' => 'mybb',
            'mode' => 'one_off',
            'status' => 'failed',
        ]);
        $this->runRepo->method('findByUuid')->willReturn($run);

        $request = new Psr7Request('POST', '/api/v1/migration/runs/run-rb-1/rollback');
        $response = $this->apiController->rollback($request, ['uuid' => 'run-rb-1']);

        $this->assertSame(200, $response->getStatusCode());
        $data = json_decode((string)$response->getBody(), true);
        $this->assertTrue($data['data']['success']);
    }
}
