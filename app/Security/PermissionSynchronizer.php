<?php

declare(strict_types=1);

namespace App\Security;

use App\Database\Connection;
use App\Database\EntityManager;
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
        if ($source instanceof EntityManager) {
            $conn = $source->getConnection();
            $pdo = $conn->getPdo();
        } elseif ($source instanceof Connection) {
            $pdo = $source->getPdo();
        } elseif ($source instanceof PDO) {
            $pdo = $source;
        } else {
            $conn = function_exists('app') && app()->has(Connection::class)
                ? app(Connection::class)
                : new Connection();
            $pdo = $conn->getPdo();
        }

        if ($pdo === null) {
            return new PermissionSyncReport();
        }

        $now = date('Y-m-d H:i:s');
        $created = [];
        $updated = [];
        $assignedCount = 0;
        $syncedAliases = [];

        $allDefinitions = $this->registry->getAllDefinitions();
        $aliases = $this->registry->getAliases();

        $existingRows = [];
        $stmt = $pdo->query('SELECT id, slug, name FROM permissions');
        if ($stmt !== false) {
            $existingRows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }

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

        $insertPermStmt = $pdo->prepare('INSERT INTO permissions (slug, name, created_at, updated_at) VALUES (?, ?, ?, ?)');
        $updatePermStmt = $pdo->prepare('UPDATE permissions SET name = ?, updated_at = ? WHERE id = ?');

        $permissionIdMap = [];
        foreach ($allDefinitions as $slug => $def) {
            $labelKey = $def->labelKey;

            if (isset($existingBySlug[$slug])) {
                $existing = $existingBySlug[$slug];
                $id = (int)$existing['id'];
                $permissionIdMap[$slug] = $id;

                if (($existing['name'] ?? '') !== $labelKey) {
                    $updatePermStmt->execute([$labelKey, $now, $id]);
                    $updated[] = $slug;
                }
            } else {
                $insertPermStmt->execute([$slug, $labelKey, $now, $now]);
                $newId = (int)$pdo->lastInsertId();
                if ($newId <= 0) {
                    $lookup = $pdo->prepare('SELECT id FROM permissions WHERE slug = ?');
                    $lookup->execute([$slug]);
                    $newId = (int)$lookup->fetchColumn();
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
        $stmtRp = $pdo->query('SELECT role_id, permission_id FROM role_permissions');
        if ($stmtRp !== false) {
            $rpRows = $stmtRp->fetchAll(PDO::FETCH_ASSOC) ?: [];
            foreach ($rpRows as $rpRow) {
                $rId = (int)($rpRow['role_id'] ?? 0);
                $pId = (int)($rpRow['permission_id'] ?? 0);
                if ($rId > 0 && $pId > 0) {
                    $existingRolePerms["{$rId}_{$pId}"] = true;
                }
            }
        }

        $insertRolePermStmt = $pdo->prepare('INSERT INTO role_permissions (role_id, permission_id) VALUES (?, ?)');

        foreach ($aliases as $aliasSlug => $canonicalSlug) {
            if (!isset($existingBySlug[$aliasSlug]) || !isset($permissionIdMap[$canonicalSlug])) {
                continue;
            }

            $legacyId = (int)$existingBySlug[$aliasSlug]['id'];
            $canonicalId = (int)$permissionIdMap[$canonicalSlug];

            if ($legacyId === $canonicalId) {
                continue;
            }

            $findLegacyStmt = $pdo->prepare('SELECT role_id FROM role_permissions WHERE permission_id = ?');
            $findLegacyStmt->execute([$legacyId]);
            $legacyRoleAssignments = $findLegacyStmt->fetchAll(PDO::FETCH_COLUMN) ?: [];

            foreach ($legacyRoleAssignments as $rId) {
                $roleId = (int)$rId;
                $key = "{$roleId}_{$canonicalId}";
                if (!isset($existingRolePerms[$key])) {
                    $insertRolePermStmt->execute([$roleId, $canonicalId]);
                    $existingRolePerms[$key] = true;
                    $assignedCount++;
                }
            }

            $syncedAliases[$aliasSlug] = $canonicalSlug;
        }

        $roles = [];
        $stmtRoles = $pdo->query('SELECT id, name, slug FROM roles');
        if ($stmtRoles !== false) {
            $roles = $stmtRoles->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }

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
                    $insertRolePermStmt->execute([$roleId, $pId]);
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
