<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Application\Admin\Localization\LocalizationPolicyCommandService;
use App\Application\Admin\Localization\LocalizationPolicyQueryService;
use App\Core\Container;
use App\Core\Routing\RouteCatalog;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\LocalizationPolicy;
use App\Domain\Entities\User;
use App\Http\Controllers\Admin\AdminLocalizationController;
use App\Http\Psr7Request;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;
use App\Modules\Operations\Infrastructure\Persistence\DatabaseLocalizationPolicyRepository;
use PHPUnit\Framework\TestCase;

final class AdminLocalizationControllerTest extends TestCase
{
    private Connection $connection;
    private EntityManager $em;
    private DatabaseLocalizationPolicyRepository $repository;
    private LocalizationPolicyQueryService $queryService;
    private LocalizationPolicyCommandService $commandService;
    private AdminLocalizationController $controller;

    protected function setUp(): void
    {
        parent::setUp();

        $this->connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        $this->em = new EntityManager($this->connection);
        $runner = new MigrationRunner($this->connection);
        $runner->runUp();

        $this->repository = new DatabaseLocalizationPolicyRepository($this->em);
        $this->queryService = new LocalizationPolicyQueryService($this->repository, RouteCatalog::getDefaultInstance());
        $this->commandService = new LocalizationPolicyCommandService($this->repository);

        $container = Container::getInstance();
        $translator = $container->has(Translator::class) ? $container->get(Translator::class) : new Translator('tr', 'tr');
        $responder = new AdminResponder(new \App\View\TemplateEngine(), $translator);

        $this->controller = new AdminLocalizationController(
            $this->queryService,
            $this->commandService,
            $responder,
            $translator
        );

        $_SESSION = [
            'user_id' => 1,
            'role_id' => 1,
            'is_super_admin' => 1,
        ];
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        $_SESSION = [];
    }

    public function testIndexRendersSuccessfully(): void
    {
        $request = new Psr7Request('GET', route_path('admin.localization.update'));
        $response = $this->controller->index($request);

        $this->assertSame(200, $response->getStatusCode());
        $body = (string)$response->getBody();
        $this->assertStringContainsString(sanitize((string)__('admin.localization.title')), $body);
        $this->assertStringContainsString('id="localization-form"', $body);
    }

    public function testPreviewReturnsJsonWithSamples(): void
    {
        $payload = [
            'url_mode' => 'fixed',
            'url_fixed_locale' => 'en',
            'url_prefix_mode' => 'all',
            'date_mode' => 'interface',
            'date_style' => 'long',
            'date_timezone' => 'Europe/Istanbul',
        ];

        $request = (new Psr7Request('POST', route_path('admin.localization.preview'), ['Content-Type' => 'application/json']))
            ->withParsedBody($payload);

        $response = $this->controller->preview($request);

        $this->assertSame(200, $response->getStatusCode());
        $data = json_decode((string)$response->getBody(), true);
        $this->assertTrue($data['is_valid']);
        $this->assertArrayHasKey('url_samples', $data);
        $this->assertArrayHasKey('date_samples', $data);
        $this->assertSame('http://localhost:8080/tr/thread/topluluk-kurallari', $data['url_samples']['threads.show']['tr']);
    }

    public function testPreviewReturnsValidationErrorsOnInvalidInput(): void
    {
        $payload = [
            'url_mode' => 'invalid_mode',
            'date_timezone' => 'Invalid/Zone',
        ];

        $request = (new Psr7Request('POST', route_path('admin.localization.preview'), ['Content-Type' => 'application/json']))
            ->withParsedBody($payload);

        $response = $this->controller->preview($request);

        $this->assertSame(422, $response->getStatusCode());
        $data = json_decode((string)$response->getBody(), true);
        $this->assertFalse($data['is_valid']);
        $this->assertArrayHasKey('url_mode', $data['errors']);
        $this->assertArrayHasKey('date_timezone', $data['errors']);
    }

    public function testUpdateSuccessfullyIncrementsRevision(): void
    {
        $policy = LocalizationPolicy::createDefault('default');
        $policy->revision = 1;
        $this->repository->save($policy);

        $payload = [
            'revision' => 1,
            'url_mode' => 'follow_interface',
            'url_prefix_mode' => 'all',
            'date_mode' => 'interface',
            'date_style' => 'long',
            'date_timezone' => 'Europe/Istanbul',
        ];

        $request = (new Psr7Request('POST', route_path('admin.localization.update'), ['Accept' => 'application/json']))
            ->withParsedBody($payload);

        $response = $this->controller->update($request);

        $this->assertSame(200, $response->getStatusCode());
        $data = json_decode((string)$response->getBody(), true);
        $this->assertTrue($data['success']);
        $this->assertSame(2, $data['new_revision']);

        $saved = $this->repository->findByTenantId('default');
        $this->assertSame(2, $saved->revision);
        $this->assertSame('managed', $saved->url_behavior_version);
    }

    public function testUpdateDetectsStaleRevisionAndReturns409Conflict(): void
    {
        $policy = LocalizationPolicy::createDefault('default');
        $policy->revision = 3;
        $this->repository->save($policy);

        $payload = [
            'revision' => 2,
            'url_mode' => 'follow_interface',
        ];

        $request = (new Psr7Request('POST', route_path('admin.localization.update'), ['Accept' => 'application/json']))
            ->withParsedBody($payload);

        $response = $this->controller->update($request);

        $this->assertSame(409, $response->getStatusCode());
        $data = json_decode((string)$response->getBody(), true);
        $this->assertTrue($data['conflict']);
        $this->assertSame(3, $data['current_revision']);
    }

    public function testRestoreCreatesNewRevisionIncrement(): void
    {
        $policy = LocalizationPolicy::createDefault('default');
        $policy->revision = 2;
        $this->repository->save($policy);

        $payload = [
            'target_revision' => 1,
            'revision' => 2,
        ];

        $request = (new Psr7Request('POST', route_path('admin.localization.restore'), ['Accept' => 'application/json']))
            ->withParsedBody($payload);

        $response = $this->controller->restore($request);

        $this->assertSame(200, $response->getStatusCode());
        $data = json_decode((string)$response->getBody(), true);
        $this->assertTrue($data['success']);
        $this->assertSame(3, $data['new_revision']);
    }
}
