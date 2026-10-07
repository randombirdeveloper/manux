<?php

declare(strict_types=1);

namespace Tests\Integration\Tenancy;

use App\Tenancy\Contracts\TenantAwareRepositoryInterface;
use App\Tenancy\TenantAwareRepositoryTrait;
use App\Tenancy\TenantContext;
use App\Tenancy\TenantScopedQueryBuilder;
use PDO;
use PHPUnit\Framework\TestCase;

final class CrossTenantIsolationTest extends TestCase
{
    private PDO $pdo;

    protected function setUp(): void
    {
        TenantContext::reset();
        $this->pdo = new PDO('sqlite::memory:');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->exec('CREATE TABLE test_threads (id INTEGER PRIMARY KEY AUTOINCREMENT, title TEXT, tenant_id TEXT)');
    }

    protected function tearDown(): void
    {
        TenantContext::reset();
    }

    public function testTenantContextLifecycle(): void
    {
        self::assertSame('default', TenantContext::getTenantId());
        self::assertTrue(TenantContext::isDefault());

        TenantContext::setTenantId('tenant_alpha');
        self::assertSame('tenant_alpha', TenantContext::getTenantId());
        self::assertFalse(TenantContext::isDefault());

        $result = TenantContext::runAs('tenant_beta', function (): string {
            return TenantContext::getTenantId();
        });

        self::assertSame('tenant_beta', $result);
        self::assertSame('tenant_alpha', TenantContext::getTenantId());

        TenantContext::reset();
        self::assertSame('default', TenantContext::getTenantId());
    }

    public function testTenantScopedQueryBuilderSqlGeneration(): void
    {
        TenantContext::setTenantId('tenant_acme');
        $builder = new TenantScopedQueryBuilder($this->pdo);
        $builder->table('test_threads')->select('id', 'title');

        $sql = $builder->toSql();
        self::assertStringContainsString('tenant_id', $sql);
        self::assertContains('tenant_acme', $builder->getBindings());

        $freshBuilder = new TenantScopedQueryBuilder($this->pdo);
        $unscoped = $freshBuilder->table('test_threads')->select('id', 'title')->withoutTenantScope();
        $unscopedSql = $unscoped->toSql();
        self::assertStringNotContainsString('WHERE', $unscopedSql);
    }

    public function testCrossTenantReadIsolation(): void
    {
        $this->pdo->exec("INSERT INTO test_threads (title, tenant_id) VALUES ('Alpha Thread 1', 'tenant_alpha')");
        $this->pdo->exec("INSERT INTO test_threads (title, tenant_id) VALUES ('Alpha Thread 2', 'tenant_alpha')");
        $this->pdo->exec("INSERT INTO test_threads (title, tenant_id) VALUES ('Beta Thread 1', 'tenant_beta')");

        TenantContext::setTenantId('tenant_alpha');
        $alphaBuilder = new TenantScopedQueryBuilder($this->pdo);
        $alphaThreads = $alphaBuilder->table('test_threads')->get();

        self::assertCount(2, $alphaThreads);
        foreach ($alphaThreads as $row) {
            self::assertSame('tenant_alpha', $row['tenant_id']);
            self::assertStringContainsString('Alpha', $row['title']);
        }

        TenantContext::setTenantId('tenant_beta');
        $betaBuilder = new TenantScopedQueryBuilder($this->pdo);
        $betaThreads = $betaBuilder->table('test_threads')->get();

        self::assertCount(1, $betaThreads);
        self::assertSame('tenant_beta', $betaThreads[0]['tenant_id']);
        self::assertSame('Beta Thread 1', $betaThreads[0]['title']);

        TenantContext::setTenantId('tenant_gamma');
        $gammaBuilder = new TenantScopedQueryBuilder($this->pdo);
        $gammaThreads = $gammaBuilder->table('test_threads')->get();

        self::assertCount(0, $gammaThreads);
    }

    public function testCrossTenantWriteAndMutationIsolation(): void
    {
        $this->pdo->exec("INSERT INTO test_threads (title, tenant_id) VALUES ('Alpha Thread', 'tenant_alpha')");

        TenantContext::setTenantId('tenant_beta');
        $builder = new TenantScopedQueryBuilder($this->pdo);
        $updatedRows = $builder->table('test_threads')->where('title', '=', 'Alpha Thread')->update(['title' => 'Hacked Thread']);

        self::assertSame(0, $updatedRows);

        $deleteBuilder = new TenantScopedQueryBuilder($this->pdo);
        $deletedRows = $deleteBuilder->table('test_threads')->where('title', '=', 'Alpha Thread')->delete();
        self::assertSame(0, $deletedRows);

        $stmt = $this->pdo->query("SELECT title FROM test_threads WHERE tenant_id = 'tenant_alpha'");
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        self::assertIsArray($row);
        self::assertSame('Alpha Thread', $row['title']);
    }

    public function testTenantScopedQueryBuilderAutoInjectsTenantOnInsert(): void
    {
        TenantContext::setTenantId('tenant_delta');
        $builder = new TenantScopedQueryBuilder($this->pdo);
        $builder->table('test_threads')->insert(['title' => 'Delta Thread']);

        $stmt = $this->pdo->query("SELECT * FROM test_threads WHERE title = 'Delta Thread'");
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        self::assertIsArray($row);
        self::assertSame('tenant_delta', $row['tenant_id']);
    }

    public function testTenantAwareRepositoryTraitScoping(): void
    {
        $repo = new class () implements TenantAwareRepositoryInterface {
            use TenantAwareRepositoryTrait;
        };

        TenantContext::setTenantId('tenant_enterprise');
        self::assertSame('tenant_enterprise', $repo->getTenantId());

        $scopedCriteria = $repo->applyTenantScope(['category_id' => 5]);
        self::assertSame(['category_id' => 5, 'tenant_id' => 'tenant_enterprise'], $scopedCriteria);

        $explicitCriteria = $repo->applyTenantScope(['tenant_id' => 'custom_tenant', 'category_id' => 5]);
        self::assertSame(['tenant_id' => 'custom_tenant', 'category_id' => 5], $explicitCriteria);
    }
}
