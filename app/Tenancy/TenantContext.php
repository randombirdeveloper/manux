<?php

declare(strict_types=1);

namespace App\Tenancy;

final class TenantContext
{
    private static string $tenantId = 'default';
    private static ?self $instance = null;

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    public static function getTenantId(): string
    {
        if (function_exists('app') && app()->has('tenant_id')) {
            $bound = app('tenant_id');
            if (is_string($bound) && $bound !== '') {
                return $bound;
            }
        }

        return self::$tenantId;
    }

    public static function getCurrentTenant(): string
    {
        return self::getTenantId();
    }

    public static function setTenantId(string $tenantId): void
    {
        $normalized = (new TenantResolver())->normalize($tenantId);
        self::$tenantId = $normalized;

        if (function_exists('app')) {
            app()->instance('tenant_id', $normalized);
        }
    }

    public static function setCurrentTenant(string $tenantId): void
    {
        self::setTenantId($tenantId);
    }

    public static function reset(): void
    {
        self::$tenantId = 'default';

        if (function_exists('app') && app()->has('tenant_id')) {
            app()->instance('tenant_id', 'default');
        }
    }

    public static function isDefault(): bool
    {
        return self::getTenantId() === 'default';
    }

    public static function runAs(string $tenantId, callable $callback): mixed
    {
        $previousTenant = self::getTenantId();
        try {
            self::setTenantId($tenantId);
            return $callback();
        } finally {
            self::setTenantId($previousTenant);
        }
    }
}
