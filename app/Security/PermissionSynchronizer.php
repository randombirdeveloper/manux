<?php

declare(strict_types=1);

namespace App\Security;

use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\Query\QueryBuilder;
use App\Security\DTO\PermissionSyncReport;
use PDO;

final class PermissionSynchronizer
{
    private PermissionRegistry $registry;

    public function __construct(?PermissionRegistry $registry = null)
    {
        $this->registry = $registry ?? PermissionRegistry::getInstance();
    }

    public function sync(EntityManager|Connection|PDO|null $source = null): PermissionSyncReport
    {
        if ($source instanceof Connection) {
            $connection = $source;
        } elseif ($source instanceof EntityManager) {
            $connection = $source->getConnection();
        } elseif ($source instanceof PDO) {
            $connection = new Connection($source);
        } else {
            $connection = function_exists('app') && app()->has(Connection::class)
                ? app(Connection::class)
                : new Connection();
        }

        if ($connection->getPdo() === null) {
            return new PermissionSyncReport();
        }

        $now = date('Y-m-d H:i:s');
        $created = [];
        $updated = [];
        $assignedCount = 0;
        $syncedAliases = [];

        $allDefinitions = $this->registry->getAllDefinitions();
        $aliases = $this->registry->getAliases();

        $existingRows = (new QueryBuilder($connection))
            ->table('permissions')
            ->select('id', 'slug', 'name')
            ->get();

        $existingBySlug = [];
        $existingById = [];
        foreach ($existingRows as $row) {
            $slug = (string)($row['slug'] ?? '');
            $id = (int)($row['id'] ?? 0);
            if ($slug !== '' && $id > 0) {
                $existingBySlug[$slug] = $row;
                $existingById[$id] = $slug;
            }
        }

        $permissionIdMap = [];
        foreach ($allDefinitions as $slug => $def) {
            $labelKey = $def->labelKey;

            if (isset($existingBySlug[$slug])) {
                $existing = $existingBySlug[$slug];
                $id = (int)$existing['id'];
                $permissionIdMap[$slug] = $id;

                if (($existing['name'] ?? '') !== $labelKey) {
                    (new QueryBuilder($connection))
                        ->table('permissions')
                        ->where('id', $id)
                        ->update([
                            'name' => $labelKey,
                            'updated_at' => $now,
                        ]);
                    $updated[] = $slug;
                }
            } else {
                $newId = (int)(new QueryBuilder($connection))
                    ->table('permissions')
                    ->insertGetId([
                        'slug' => $slug,
                        'name' => $labelKey,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                if ($newId <= 0) {
                    $lookup = (new QueryBuilder($connection))
                        ->table('permissions')
                        ->select('id')
                        ->where('slug', $slug)
                        ->first();
                    $newId = (int)($lookup['id'] ?? 0);
                }
                $permissionIdMap[$slug] = $newId;
                $existingBySlug[$slug] = ['id' => $newId, 'slug' => $slug, 'name' => $labelKey];
                $existingById[$newId] = $slug;
                $created[] = $slug;
            }
        }

        $unknown = [];
        foreach ($existingBySlug as $slug => $row) {
            if (!isset($allDefinitions[$slug]) && !isset($aliases[$slug])) {
                $unknown[] = $slug;
            }
        }

        $existingRolePerms = [];
        $rpRows = (new QueryBuilder($connection))
            ->table('role_permissions')
            ->select('role_id', 'permission_id')
            ->get();
        foreach ($rpRows as $rpRow) {
            $rId = (int)($rpRow['role_id'] ?? 0);
            $pId = (int)($rpRow['permission_id'] ?? 0);
            if ($rId > 0 && $pId > 0) {
                $existingRolePerms["{$rId}_{$pId}"] = true;
            }
        }

        foreach ($aliases as $aliasSlug => $canonicalSlug) {
            if (!isset($existingBySlug[$aliasSlug]) || !isset($permissionIdMap[$canonicalSlug])) {
                continue;
            }

            $legacyId = (int)$existingBySlug[$aliasSlug]['id'];
            $canonicalId = (int)$permissionIdMap[$canonicalSlug];

            if ($legacyId === $canonicalId) {
                continue;
            }

            $legacyRoleAssignments = (new QueryBuilder($connection))
                ->table('role_permissions')
                ->select('role_id')
                ->where('permission_id', $legacyId)
                ->pluck('role_id');

            foreach ($legacyRoleAssignments as $rId) {
                $roleId = (int)$rId;
                $key = "{$roleId}_{$canonicalId}";
                if (!isset($existingRolePerms[$key])) {
                    (new QueryBuilder($connection))
                        ->table('role_permissions')
                        ->insert([
                            'role_id' => $roleId,
                            'permission_id' => $canonicalId,
                        ]);
                    $existingRolePerms[$key] = true;
                    $assignedCount++;
                }
            }

            $syncedAliases[$aliasSlug] = $canonicalSlug;
        }

        $roles = (new QueryBuilder($connection))
            ->table('roles')
            ->select('id', 'name', 'slug')
            ->get();

        $roleMap = [];
        foreach ($roles as $r) {
            $id = (int)$r['id'];
            $slug = (string)($r['slug'] ?? '');
            $name = (string)($r['name'] ?? '');
            if ($slug !== '') {
                $roleMap[$slug] = $id;
            }
            if ($name !== '') {
                $roleMap[$name] = $id;
            }
            if ($slug === 'admin' && !isset($roleMap['administrator'])) {
                $roleMap['administrator'] = $id;
            }
        }

        $roleMatrix = $this->registry->getDefaultRoleMatrix();

        foreach ($roleMatrix as $roleCode => $allowedSlugs) {
            $roleId = $roleMap[$roleCode] ?? null;
            if ($roleId === null || $roleId <= 0) {
                continue;
            }

            foreach ($allowedSlugs as $slug) {
                $pId = $permissionIdMap[$slug] ?? null;
                if ($pId === null || $pId <= 0) {
                    continue;
                }

                $key = "{$roleId}_{$pId}";
                if (!isset($existingRolePerms[$key])) {
                    (new QueryBuilder($connection))
                        ->table('role_permissions')
                        ->insert([
                            'role_id' => $roleId,
                            'permission_id' => $pId,
                        ]);
                    $existingRolePerms[$key] = true;
                    $assignedCount++;
                }
            }
        }

        return new PermissionSyncReport(
            createdPermissions: $created,
            updatedPermissions: $updated,
            assignedRolePermissions: $assignedCount,
            unknownPermissions: $unknown,
            syncedAliases: $syncedAliases
        );
    }
}
