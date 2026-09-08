<?php

declare(strict_types=1);

namespace App\Modules\Experience\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Entities\TranslationOverride;
use App\Modules\Experience\Domain\Repository\TranslationOverrideRepositoryInterface;

class DatabaseTranslationOverrideRepository implements TranslationOverrideRepositoryInterface
{
    private EntityStoreInterface $entityStore;
    private static array $cache = [];

    public function __construct(EntityStoreInterface|Connection|null $entityStoreOrConnection = null)
    {
        if ($entityStoreOrConnection instanceof EntityStoreInterface) {
            $this->entityStore = $entityStoreOrConnection;
        } elseif ($entityStoreOrConnection instanceof Connection) {
            $this->entityStore = new EntityManager($entityStoreOrConnection);
        } elseif (function_exists('app') && app()->has(EntityStoreInterface::class)) {
            $this->entityStore = app(EntityStoreInterface::class);
        } else {
            $this->entityStore = new EntityManager();
        }
    }

    public static function clearStaticCache(): void
    {
        self::$cache = [];
    }

    public function getOverrides(string $locale, string $themeName = 'default', string $tenantId = 'default'): array
    {
        $cacheKey = "{$tenantId}_{$themeName}_{$locale}";
        if (isset(self::$cache[$cacheKey])) {
            return self::$cache[$cacheKey];
        }

        $records = $this->entityStore->findBy(TranslationOverride::class, [
            'tenant_id' => $tenantId,
            'theme_name' => $themeName,
            'locale' => $locale,
        ]);

        $overrides = [];
        foreach ($records as $row) {
            $overrides[$row->translation_key] = $row->value_text;
        }

        self::$cache[$cacheKey] = $overrides;
        return $overrides;
    }

    public function getOverride(string $locale, string $key, string $themeName = 'default', string $tenantId = 'default'): ?string
    {
        $overrides = $this->getOverrides($locale, $themeName, $tenantId);
        return $overrides[$key] ?? null;
    }

    public function saveOverride(string $locale, string $key, string $value, string $themeName = 'default', string $tenantId = 'default', ?int $userId = null): bool
    {
        $existing = $this->entityStore->findOneBy(TranslationOverride::class, [
            'tenant_id' => $tenantId,
            'theme_name' => $themeName,
            'locale' => $locale,
            'translation_key' => $key,
        ]);

        if (!$existing instanceof TranslationOverride) {
            $existing = new TranslationOverride();
            $existing->tenant_id = $tenantId;
            $existing->theme_name = $themeName;
            $existing->locale = $locale;
            $existing->translation_key = $key;
            $existing->created_by = $userId;
        }

        $existing->value_text = $value;
        $existing->updated_by = $userId;
        $existing->updated_at = date('Y-m-d H:i:s');
        $this->entityStore->save($existing);

        $cacheKey = "{$tenantId}_{$themeName}_{$locale}";
        unset(self::$cache[$cacheKey]);

        return true;
    }

    public function deleteOverride(string $locale, string $key, string $themeName = 'default', string $tenantId = 'default'): bool
    {
        $this->entityStore->deleteWhere(TranslationOverride::class, [
            'tenant_id' => $tenantId,
            'theme_name' => $themeName,
            'locale' => $locale,
            'translation_key' => $key,
        ]);

        $cacheKey = "{$tenantId}_{$themeName}_{$locale}";
        unset(self::$cache[$cacheKey]);

        return true;
    }

    public function resetOverrides(string $themeName = 'default', string $tenantId = 'default', ?string $locale = null): bool
    {
        $criteria = [
            'tenant_id' => $tenantId,
            'theme_name' => $themeName,
        ];
        if ($locale !== null) {
            $criteria['locale'] = $locale;
        }

        $this->entityStore->deleteWhere(TranslationOverride::class, $criteria);
        self::clearStaticCache();

        return true;
    }
}
