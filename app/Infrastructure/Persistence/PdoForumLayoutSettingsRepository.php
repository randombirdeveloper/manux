<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Entities\ThemeCustomization;
use App\Domain\Repositories\ForumLayoutRevisionRepositoryInterface;
use App\Domain\Repositories\ForumLayoutSettingsRepositoryInterface as LegacyForumLayoutSettingsRepositoryInterface;
use App\Domain\ValueObjects\ForumLayoutMode;
use App\Exceptions\OptimisticLockException;
use App\Modules\Experience\Domain\Repository\ForumLayoutSettingsRepositoryInterface;
use App\Security\AuditLoggerInterface;

class PdoForumLayoutSettingsRepository implements ForumLayoutSettingsRepositoryInterface, LegacyForumLayoutSettingsRepositoryInterface
{
    private EntityStoreInterface $entityStore;
    private ?AuditLoggerInterface $auditLogger;
    private ?ForumLayoutRevisionRepositoryInterface $revisionRepository;
    private static ?\WeakMap $cache = null;

    public function __construct(
        EntityStoreInterface|Connection|null $entityStoreOrConnection = null,
        ?AuditLoggerInterface $auditLogger = null,
        ?ForumLayoutRevisionRepositoryInterface $revisionRepository = null
    ) {
        if ($entityStoreOrConnection instanceof EntityStoreInterface) {
            $this->entityStore = $entityStoreOrConnection;
        } elseif ($entityStoreOrConnection instanceof Connection) {
            $this->entityStore = new EntityManager($entityStoreOrConnection);
        } elseif (function_exists('app') && app()->has(EntityStoreInterface::class)) {
            $this->entityStore = app(EntityStoreInterface::class);
        } else {
            $this->entityStore = new EntityManager();
        }

        $this->auditLogger = $auditLogger ?? (
            function_exists('app') && app()->has(AuditLoggerInterface::class)
                ? app(AuditLoggerInterface::class)
                : null
        );

        $this->revisionRepository = $revisionRepository ?? (
            function_exists('app') && app()->has(ForumLayoutRevisionRepositoryInterface::class)
                ? app(ForumLayoutRevisionRepositoryInterface::class)
                : null
        );
    }

    public function getLayout(string $themeName, string $tenantId = 'default'): ?array
    {
        self::$cache ??= new \WeakMap();
        $cacheKey = "{$themeName}:{$tenantId}";
        $storeCache = self::$cache[$this->entityStore] ?? [];
        if (array_key_exists($cacheKey, $storeCache)) {
            return $storeCache[$cacheKey];
        }

        $existing = $this->entityStore->findOneBy(ThemeCustomization::class, [
            'theme_name' => $themeName,
            'scope' => 'layout',
            'section' => 'forum_layout',
            'key_name' => 'mode',
            'tenant_id' => $tenantId,
        ]);

        if (!($existing instanceof ThemeCustomization) && $themeName !== 'default') {
            $existing = $this->entityStore->findOneBy(ThemeCustomization::class, [
                'theme_name' => 'default',
                'scope' => 'layout',
                'section' => 'forum_layout',
                'key_name' => 'mode',
                'tenant_id' => $tenantId,
            ]);
        }

        if (!($existing instanceof ThemeCustomization)) {
            $storeCache[$cacheKey] = null;
            self::$cache[$this->entityStore] = $storeCache;
            return null;
        }

        $result = [
            'mode' => $existing->value_text,
            'version' => (int)$existing->version,
        ];
        $storeCache[$cacheKey] = $result;
        self::$cache[$this->entityStore] = $storeCache;

        return $result;
    }

    public function saveLayout(string $themeName, string $tenantId, ForumLayoutMode $mode, int $expectedVersion): int
    {
        return $this->entityStore->transactional(function () use ($themeName, $tenantId, $mode, $expectedVersion): int {
            $existing = $this->entityStore->findOneBy(ThemeCustomization::class, [
                'theme_name' => $themeName,
                'scope' => 'layout',
                'section' => 'forum_layout',
                'key_name' => 'mode',
                'tenant_id' => $tenantId,
            ]);

            if ($existing instanceof ThemeCustomization) {
                if ($existing->version !== $expectedVersion) {
                    throw OptimisticLockException::forConflict();
                }

                if ($existing->value_text === $mode->value) {
                    return $existing->version;
                }

                $previousMode = $existing->value_text;
                $existing->value_text = $mode->value;
                $existing->updated_at = date('Y-m-d H:i:s');

                try {
                    $this->entityStore->save($existing);
                    $this->entityStore->flush();
                    self::$cache = new \WeakMap();
                } catch (\App\Exceptions\PersistenceException $e) {
                    throw OptimisticLockException::forConflict();
                }

                $newVersion = (int)$existing->version;

                if ($this->auditLogger !== null) {
                    $this->auditLogger->log('theme.layout_changed', null, [
                        'theme_name' => $themeName,
                        'tenant_id' => $tenantId,
                        'from_mode' => $previousMode,
                        'to_mode' => $mode->value,
                        'version' => $newVersion,
                    ]);
                }

                if ($this->revisionRepository !== null) {
                    $this->revisionRepository->record($themeName, $tenantId, $mode, $newVersion);
                }

                return $newVersion;
            }

            if ($expectedVersion > 1) {
                throw OptimisticLockException::forConflict();
            }

            $newRecord = new ThemeCustomization();
            $newRecord->theme_name = $themeName;
            $newRecord->tenant_id = $tenantId;
            $newRecord->scope = 'layout';
            $newRecord->section = 'forum_layout';
            $newRecord->key_name = 'mode';
            $newRecord->value_text = $mode->value;
            $newRecord->version = 1;

            $this->entityStore->save($newRecord);
            $this->entityStore->flush();
            self::$cache = new \WeakMap();

            if ($this->auditLogger !== null) {
                $this->auditLogger->log('theme.layout_changed', null, [
                    'theme_name' => $themeName,
                    'tenant_id' => $tenantId,
                    'from_mode' => null,
                    'to_mode' => $mode->value,
                    'version' => 1,
                ]);
            }

            if ($this->revisionRepository !== null) {
                $this->revisionRepository->record($themeName, $tenantId, $mode, 1);
            }

            return 1;
        });
    }
}
