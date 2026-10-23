<?php

declare(strict_types=1);

namespace App\Modules\Experience\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Application\Contracts\ThemeCustomizationRepositoryInterface as ApplicationThemeCustomizationRepositoryInterface;
use App\Domain\Entities\ThemeCustomization;
use App\Modules\Experience\Domain\Repository\ThemeCustomizationRepositoryInterface;

class DatabaseThemeCustomizationRepository implements ThemeCustomizationRepositoryInterface, ApplicationThemeCustomizationRepositoryInterface
{
    private EntityStoreInterface $entityStore;
    private static ?\WeakMap $cache = null;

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

    public function getCustomizations(string $themeName, string $tenantId = 'default', ?string $scope = null): array
    {
        self::$cache ??= new \WeakMap();
        $cacheKey = "{$themeName}:{$tenantId}:" . ($scope ?? '*');
        $storeCache = self::$cache[$this->entityStore] ?? [];
        if (array_key_exists($cacheKey, $storeCache)) {
            return $storeCache[$cacheKey];
        }

        $criteria = [
            'theme_name' => $themeName,
            'tenant_id' => $tenantId,
        ];
        if ($scope !== null) {
            $criteria['scope'] = $scope;
        }

        try {
            $records = $this->entityStore->findBy(ThemeCustomization::class, $criteria);
        } catch (\Throwable) {
            return [];
        }

        $customizations = [];
        foreach ($records as $row) {
            $customizations[$row->section][$row->key_name] = $row->value_text;
        }

        $storeCache[$cacheKey] = $customizations;
        self::$cache[$this->entityStore] = $storeCache;

        return $customizations;
    }

    public function saveCustomization(string $themeName, string $section, string $key, string $value, string $tenantId = 'default', string $scope = 'tokens'): bool
    {
        $existing = $this->entityStore->findOneBy(ThemeCustomization::class, [
            'theme_name' => $themeName,
            'scope' => $scope,
            'section' => $section,
            'key_name' => $key,
            'tenant_id' => $tenantId,
        ]);

        if (!($existing instanceof ThemeCustomization)) {
            $existing = new ThemeCustomization();
            $existing->theme_name = $themeName;
            $existing->scope = $scope;
            $existing->section = $section;
            $existing->key_name = $key;
            $existing->tenant_id = $tenantId;
        }

        $existing->value_text = $value;
        $existing->scope = $scope;
        $existing->updated_at = date('Y-m-d H:i:s');
        $this->entityStore->save($existing);
        self::$cache = new \WeakMap();

        return true;
    }

    public function saveBatch(string $themeName, array $customizations, string $tenantId = 'default', string $scope = 'tokens'): void
    {
        foreach ($customizations as $section => $fields) {
            if (is_array($fields)) {
                foreach ($fields as $key => $val) {
                    $this->saveCustomization($themeName, $section, $key, (string)$val, $tenantId, $scope);
                }
            }
        }
    }

    public function generateCustomCss(string $themeName, string $tenantId = 'default'): string
    {
        $custom = $this->getCustomizations($themeName, $tenantId, 'tokens');
        if (empty($custom)) {
            $custom = $this->getCustomizations($themeName, $tenantId);
        }

        if (empty($custom)) {
            return '';
        }

        $css = ":root {\n";
        if (isset($custom['colors'])) {
            foreach ($custom['colors'] as $key => $val) {
                $css .= "  --color-{$key}: {$val};\n";
            }
        }
        if (isset($custom['typography'])) {
            foreach ($custom['typography'] as $key => $val) {
                $css .= "  --font-{$key}: {$val};\n";
            }
        }
        $css .= "}\n";

        if (!empty($custom['custom_css']['code'])) {
            $css .= "\n" . $custom['custom_css']['code'] . "\n";
        }

        return $css;
    }

    public function resetCustomizations(string $themeName, string $tenantId = 'default', ?string $scope = null): bool
    {
        $criteria = [
            'theme_name' => $themeName,
            'tenant_id' => $tenantId,
        ];
        if ($scope !== null) {
            $criteria['scope'] = $scope;
        }

        $this->entityStore->deleteWhere(ThemeCustomization::class, $criteria);
        self::$cache = new \WeakMap();
        return true;
    }
}
