<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Core\Container;
use App\Core\Routing\LocalizedPathResolver;
use App\Core\Routing\RouteCatalog;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\LocalizationPolicy;
use App\I18n\DateTimeFormatterInterface;
use App\I18n\IntlDateTimeFormatterAdapter;
use App\Modules\Operations\Domain\Repository\LocalizationPolicyRepositoryInterface;
use App\Modules\Operations\Infrastructure\Persistence\DatabaseLocalizationPolicyRepository;
use PHPUnit\Framework\TestCase;

final class LocalizationMultiTenancyIsolationTest extends TestCase
{
    private Connection $connection;
    private EntityManager $em;
    private DatabaseLocalizationPolicyRepository $repository;
    private RouteCatalog $catalog;

    protected function setUp(): void
    {
        parent::setUp();

        $this->connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        $this->em = new EntityManager($this->connection);
        $runner = new MigrationRunner($this->connection);
        $runner->runUp();

        $this->repository = new DatabaseLocalizationPolicyRepository($this->em);
        $this->catalog = RouteCatalog::getDefaultInstance();

        $container = Container::getInstance();
        $container->instance(LocalizationPolicyRepositoryInterface::class, $this->repository);
    }

    public function testTenantIsolationInSameProcessWithoutStateLeak(): void
    {
        $policyA = LocalizationPolicy::createDefault('tenant_a');
        $policyA->url_behavior_version = 'managed';
        $policyA->url_mode = 'fixed';
        $policyA->url_fixed_locale = 'en';
        $policyA->url_prefix_mode = 'all';
        $policyA->date_behavior_version = 'managed';
        $policyA->date_timezone = 'Europe/Istanbul';
        $this->repository->save($policyA);

        $policyB = LocalizationPolicy::createDefault('tenant_b');
        $policyB->url_behavior_version = 'managed';
        $policyB->url_mode = 'follow_interface';
        $policyB->url_prefix_mode = 'except_default';
        $policyB->url_default_locale = 'tr';
        $policyB->date_behavior_version = 'managed';
        $policyB->date_timezone = 'UTC';
        $this->repository->save($policyB);

        $container = Container::getInstance();

        $container->instance('tenant_id', 'tenant_a');
        $resolverA = new LocalizedPathResolver(['en', 'tr', 'de'], null, $this->repository);
        $this->catalog->setPathResolver($resolverA);

        $urlA = $this->catalog->resolveUrl('threads.show', ['id' => 42], 'tr');
        $this->assertStringContainsString('/tr/thread/42', $urlA);

        $formatterA = new IntlDateTimeFormatterAdapter($this->repository, 'Europe/Istanbul');
        $timestamp = 1790000000;
        $formattedA = $formatterA->format($timestamp, 'tr', 'Europe/Istanbul', 'date_time');
        $this->assertStringContainsString('2026', $formattedA);

        $container->instance('tenant_id', 'tenant_b');
        $resolverB = new LocalizedPathResolver(['en', 'tr', 'de'], null, $this->repository);
        $this->catalog->setPathResolver($resolverB);

        $urlBTr = $this->catalog->resolveUrl('threads.show', ['id' => 42], 'tr');
        $expectedPathTr = str_replace('{slug}', '42', __('routes.threads_show', [], 'tr'));
        $this->assertStringContainsString($expectedPathTr, $urlBTr);
        $this->assertStringNotContainsString('/tr/', $urlBTr);

        $urlBDe = $this->catalog->resolveUrl('threads.show', ['id' => 42], 'de');
        $expectedPathDe = str_replace('{slug}', '42', __('routes.threads_show', [], 'de'));
        $this->assertStringContainsString('/de' . $expectedPathDe, $urlBDe);

        $container->instance('tenant_id', 'tenant_a');
        $resolverAReturn = new LocalizedPathResolver(['en', 'tr', 'de'], null, $this->repository);
        $this->catalog->setPathResolver($resolverAReturn);

        $urlAReturn = $this->catalog->resolveUrl('threads.show', ['id' => 42], 'tr');
        $this->assertStringContainsString('/tr/thread/42', $urlAReturn, 'Tenant A state must remain isolated after switching from Tenant B');
    }

    protected function tearDown(): void
    {
        RouteCatalog::setDefaultInstance(null);
        Container::setInstance(null);
        parent::tearDown();
    }
}
