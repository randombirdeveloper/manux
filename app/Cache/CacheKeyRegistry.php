<?php

declare(strict_types=1);

namespace App\Cache;

final class CacheKeyRegistry
{
    public const DEFAULT_TENANT = 'default';
    public const TTL_SHORT = 300;
    public const TTL_MEDIUM = 3600;
    public const TTL_LONG = 86400;

    public static function build(string $domain, string $resource, string $tenantId, string|int $id): string
    {
        $safeTenant = self::sanitizeComponent($tenantId !== '' ? $tenantId : self::DEFAULT_TENANT);
        $safeDomain = self::sanitizeComponent($domain);
        $safeResource = self::sanitizeComponent($resource);
        $safeId = self::sanitizeComponent((string)$id);

        return "forum.{$safeDomain}.{$safeResource}.{$safeTenant}.{$safeId}";
    }

    public static function categoryTree(string $tenantId = self::DEFAULT_TENANT): string
    {
        return self::build('taxonomy', 'categories_tree', $tenantId, 'all');
    }

    public static function thread(string $tenantId, int|string $threadId): string
    {
        return self::build('forum', 'thread', $tenantId, $threadId);
    }

    public static function userProfile(string $tenantId, int|string $userId): string
    {
        return self::build('identity', 'user_profile', $tenantId, $userId);
    }

    public static function feed(string $tenantId, string $feedType = 'discover'): string
    {
        return self::build('discovery', 'feed', $tenantId, $feedType);
    }

    public static function tags(string $domain, string $tenantId = self::DEFAULT_TENANT): array
    {
        $safeTenant = self::sanitizeComponent($tenantId !== '' ? $tenantId : self::DEFAULT_TENANT);
        $safeDomain = self::sanitizeComponent($domain);

        return [
            "domain:{$safeDomain}",
            "tenant:{$safeTenant}",
            "domain_tenant:{$safeDomain}:{$safeTenant}",
        ];
    }

    private static function sanitizeComponent(string $value): string
    {
        return preg_replace('/[^a-zA-Z0-9_\-]/', '_', trim($value)) ?: 'default';
    }
}
