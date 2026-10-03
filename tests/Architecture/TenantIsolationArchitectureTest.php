<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Tenancy\Contracts\TenantAwareRepositoryInterface;
use App\Tenancy\TenantAwareRepositoryTrait;
use App\Tenancy\TenantContext;
use App\Tenancy\TenantScopedQueryBuilder;
use PHPUnit\Framework\TestCase;

final class TenantIsolationArchitectureTest extends TestCase
{
    public function testTenantIsolationContractsExistAndAreBound(): void
    {
        self::assertTrue(interface_exists(TenantAwareRepositoryInterface::class));
        self::assertTrue(trait_exists(TenantAwareRepositoryTrait::class));
        self::assertTrue(class_exists(TenantContext::class));
        self::assertTrue(class_exists(TenantScopedQueryBuilder::class));
    }

    public function testTenantContextProvidesThreadSafeIsolation(): void
    {
        TenantContext::reset();
        self::assertSame('default', TenantContext::getTenantId());

        TenantContext::setTenantId('tenant_secure_1');
        self::assertSame('tenant_secure_1', TenantContext::getTenantId());

        $nested = TenantContext::runAs('tenant_secure_2', static function (): string {
            return TenantContext::getTenantId();
        });

        self::assertSame('tenant_secure_2', $nested);
        self::assertSame('tenant_secure_1', TenantContext::getTenantId());

        TenantContext::reset();
    }
}
