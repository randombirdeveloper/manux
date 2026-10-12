<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        if (!$this->hasTable($pdo, 'roles') || !$this->hasTable($pdo, 'permissions') || !$this->hasTable($pdo, 'role_permissions')) {
            return;
        }

        $roleId = $this->findGuestRoleId($pdo);
        if ($roleId === null) {
            return;
        }

        $findPermission = $pdo->prepare('SELECT id FROM permissions WHERE slug = :slug LIMIT 1');
        $findAssignment = $pdo->prepare('SELECT 1 FROM role_permissions WHERE role_id = :role_id AND permission_id = :permission_id LIMIT 1');
        $insertAssignment = $pdo->prepare('INSERT INTO role_permissions (role_id, permission_id) VALUES (:role_id, :permission_id)');

        foreach (['thread.create', 'post.create'] as $slug) {
            $findPermission->execute(['slug' => $slug]);
            $permissionId = $findPermission->fetchColumn();
            if ($permissionId === false) {
                continue;
            }

            $findAssignment->execute([
                'role_id' => $roleId,
                'permission_id' => (int)$permissionId,
            ]);
            if ($findAssignment->fetchColumn() === false) {
                $insertAssignment->execute([
                    'role_id' => $roleId,
                    'permission_id' => (int)$permissionId,
                ]);
            }
        }
    }

    public function down(object $pdo): void
    {
        if (!$this->hasTable($pdo, 'roles') || !$this->hasTable($pdo, 'permissions') || !$this->hasTable($pdo, 'role_permissions')) {
            return;
        }

        $roleId = $this->findGuestRoleId($pdo);
        if ($roleId === null) {
            return;
        }

        $placeholders = implode(',', array_fill(0, 2, '?'));
        $permissionIds = $pdo->prepare("SELECT id FROM permissions WHERE slug IN ({$placeholders})");
        $permissionIds->execute(['thread.create', 'post.create']);
        $ids = array_map('intval', $permissionIds->fetchAll(\PDO::FETCH_COLUMN));
        if ($ids === []) {
            return;
        }

        $assignmentPlaceholders = implode(',', array_fill(0, count($ids), '?'));
        $delete = $pdo->prepare("DELETE FROM role_permissions WHERE role_id = ? AND permission_id IN ({$assignmentPlaceholders})");
        $delete->execute(array_merge([$roleId], $ids));
    }

    private function findGuestRoleId(object $pdo): ?int
    {
        $statement = $pdo->query("SELECT id FROM roles WHERE code = 'guest' OR slug = 'guest' ORDER BY id LIMIT 1");
        $roleId = $statement === false ? false : $statement->fetchColumn();
        return $roleId === false ? null : (int)$roleId;
    }
};
