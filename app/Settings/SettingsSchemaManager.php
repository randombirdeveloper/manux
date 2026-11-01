<?php

declare(strict_types=1);

namespace App\Settings;

use App\Core\Config;
use App\Domain\Entities\Role;
use App\Modules\IdentityAccess\Domain\Repository\RoleRepositoryInterface;
use App\Modules\Operations\Domain\Repository\SettingsRepositoryInterface;
use Throwable;

class SettingsSchemaManager
{
    private static array $schema = DefaultSettingsSchema::DEFINITIONS;

    public static ?array $dbCache = null;

    private ?SettingsRepositoryInterface $repository = null;

    public function __construct(?SettingsRepositoryInterface $repository = null)
    {
        if ($repository !== null) {
            $this->repository = $repository;
        } elseif (function_exists('app') && app()->has(SettingsRepositoryInterface::class)) {
            $this->repository = app(SettingsRepositoryInterface::class);
        }
    }

    private function getRepository(): SettingsRepositoryInterface
    {
        if ($this->repository !== null) {
            return $this->repository;
        }

        if (function_exists('app') && app()->has(SettingsRepositoryInterface::class)) {
            $repo = app(SettingsRepositoryInterface::class);
            if ($repo instanceof SettingsRepositoryInterface) {
                $this->repository = $repo;
                return $this->repository;
            }
        }

        $this->repository = new class () implements SettingsRepositoryInterface {
            public function find(int|string $id): ?object
            {
                return null;
            }
            public function findOneBy(array $criteria): ?object
            {
                return null;
            }
            public function findByKey(string $keyName): ?\App\Domain\Entities\SystemSetting
            {
                return null;
            }
            public function upsert(string $keyName, string $value): void
            {
            }
            public function allAsMap(): array
            {
                return [];
            }
            public function findAll(): array
            {
                return [];
            }
            public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array
            {
                return [];
            }
            public function save(object $setting): void
            {
            }
            public function delete(object $setting): void
            {
            }
        };

        return $this->repository;
    }

    public function getSchema(): array
    {
        $dbSettings = $this->loadFromDb();
        $result = [];

        foreach (self::$schema as $key => $meta) {
            $val = $dbSettings[$key] ?? Config::get("settings.{$key}", $meta['default']);
            if ($meta['type'] === 'boolean') {
                $val = (bool) filter_var($val, FILTER_VALIDATE_BOOLEAN);
            } elseif ($meta['type'] === 'number') {
                $val = (int) $val;
            } elseif (is_string($val) && (str_starts_with($val, 'admin.') || str_starts_with($val, 'messages.')) && function_exists('__')) {
                $translated = __($val);
                if ($translated !== $val) {
                    $val = $translated;
                }
            }

            $result[$key] = array_merge($meta, [
                'key' => $key,
                'value' => $val,
            ]);
        }
        return $result;
    }

    public function getSetting(string $key, mixed $default = null): mixed
    {
        $dbSettings = $this->loadFromDb();
        $val = $dbSettings[$key] ?? null;

        if ($val === null) {
            $metaDefault = self::$schema[$key]['default'] ?? $default;
            if ($key === 'site_name' && defined('APP_NAME')) {
                $metaDefault = APP_NAME;
            }
            $val = Config::get("settings.{$key}", $metaDefault);
        }

        $roleSlugMap = [
            'default_member_role_id' => 'member',
            'default_guest_role_id' => 'guest',
            'default_banned_role_id' => 'banned',
        ];
        if (isset($roleSlugMap[$key])) {
            try {
                $roleRepo = function_exists('app') && app()->has(RoleRepositoryInterface::class)
                    ? app(RoleRepositoryInterface::class)
                    : null;
                if ($roleRepo !== null) {
                    $slug = $roleSlugMap[$key];
                    $targetRole = $roleRepo->findOneBy(['code' => $slug])
                        ?? $roleRepo->findOneBy(['slug' => $slug]);
                    if ($targetRole instanceof Role && $targetRole->id !== null) {
                        $currentRole = $this->findRoleById($roleRepo, (int)$val);
                        if ($currentRole === null || ($currentRole->slug !== $slug && $currentRole->code !== $slug && ($dbSettings[$key] ?? null) === null)) {
                            return (int)$targetRole->id;
                        }
                    }
                }
            } catch (Throwable $e) {
                if (function_exists('app') && app()->has(\Psr\Log\LoggerInterface::class)) {
                    app(\Psr\Log\LoggerInterface::class)->warning($e->getMessage(), ['exception' => $e::class]);
                }
            }
        }

        if (is_string($val) && str_starts_with($val, 'admin.') && function_exists('__')) {
            $translated = __($val);
            if ($translated !== $val) {
                return $translated;
            }
        }

        return $val;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->getSetting($key, $default);
    }

    private function findRoleById(?RoleRepositoryInterface $roleRepo, int $id): ?Role
    {
        if ($roleRepo === null || $id <= 0) {
            return null;
        }
        try {
            $role = $roleRepo->find($id);
            return $role instanceof Role ? $role : null;
        } catch (Throwable $e) {
            if (function_exists('app') && app()->has(\Psr\Log\LoggerInterface::class)) {
                app(\Psr\Log\LoggerInterface::class)->warning($e->getMessage(), ['exception' => $e::class]);
            }
            return null;
        }
    }

    public function updateSetting(string $key, mixed $value): void
    {
        self::$dbCache = null;
        $stringValue = is_bool($value) ? ($value ? '1' : '0') : (string)$value;
        Config::set("settings.{$key}", $value);
        $this->getRepository()->upsert($key, $stringValue);
    }

    public function setSetting(string $key, mixed $value): void
    {
        $this->updateSetting($key, $value);
    }

    public function set(string $key, mixed $value): void
    {
        $this->updateSetting($key, $value);
    }

    public function updateSettings(array $data): void
    {
        foreach ($data as $key => $val) {
            $this->updateSetting($key, $val);
        }
    }

    public function saveSettings(array $data): void
    {
        foreach (self::$schema as $key => $meta) {
            if ($meta['type'] === 'boolean') {
                $val = isset($data[$key]) && ($data[$key] === '1' || $data[$key] === 'on' || $data[$key] === true);
            } else {
                $val = $data[$key] ?? $meta['default'];
            }
            $this->updateSetting($key, $val);
        }
    }

    private function loadFromDb(): array
    {
        if (self::$dbCache !== null) {
            return self::$dbCache;
        }

        try {
            self::$dbCache = $this->getRepository()->allAsMap();
        } catch (Throwable $e) {
            if (function_exists('app') && app()->has(\Psr\Log\LoggerInterface::class)) {
                app(\Psr\Log\LoggerInterface::class)->warning($e->getMessage(), ['exception' => $e::class]);
            }
            self::$dbCache = [];
        }

        return self::$dbCache;
    }
}
