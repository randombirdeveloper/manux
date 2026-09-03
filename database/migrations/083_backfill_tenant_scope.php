<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    private const TABLES = [
        'categories',
        'threads',
        'posts',
        'tags',
        'polls',
        'conversations',
        'notifications',
        'reports',
        'attachments',
        'audit_logs',
    ];

    public function up(object $pdo): void
    {
        if (!$this->hasTable($pdo, 'tenants')) {
            return;
        }

        $now = date('Y-m-d H:i:s');
        $stmt = $pdo->prepare("SELECT id FROM tenants WHERE slug = 'default' LIMIT 1");
        $stmt->execute();
        $tenantId = $stmt->fetchColumn();

        if ($tenantId === false || $tenantId === null) {
            $insert = $pdo->prepare("INSERT INTO tenants (slug, name, status, created_at, updated_at) VALUES ('default', 'Default Community', 'active', :created, :updated)");
            $insert->execute([':created' => $now, ':updated' => $now]);
            $tenantId = (int)$pdo->lastInsertId();
        } else {
            $tenantId = (int)$tenantId;
        }

        if ($this->hasTable($pdo, 'tenant_memberships') && $this->hasTable($pdo, 'users')) {
            $userStmt = $pdo->query('SELECT id, role_id, status FROM users');
            $users = $userStmt !== false ? $userStmt->fetchAll(PDO::FETCH_ASSOC) : [];
            $memberInsert = $pdo->prepare("INSERT OR IGNORE INTO tenant_memberships (tenant_id, user_id, role_id, status, created_at) VALUES (:tid, :uid, :rid, :status, :created)");
            if ($this->driver($pdo) !== 'sqlite') {
                $memberInsert = $pdo->prepare("INSERT IGNORE INTO tenant_memberships (tenant_id, user_id, role_id, status, created_at) VALUES (:tid, :uid, :rid, :status, :created)");
            }

            foreach ($users as $user) {
                $memberInsert->execute([
                    ':tid' => $tenantId,
                    ':uid' => (int)$user['id'],
                    ':rid' => isset($user['role_id']) ? (int)$user['role_id'] : 1,
                    ':status' => isset($user['status']) && is_string($user['status']) ? $user['status'] : 'active',
                    ':created' => $now,
                ]);
            }
        }

        foreach (self::TABLES as $table) {
            if ($this->hasTable($pdo, $table) && $this->hasColumn($pdo, $table, 'tenant_id')) {
                $pdo->exec("UPDATE `{$table}` SET `tenant_id` = {$tenantId} WHERE `tenant_id` IS NULL");
            }
        }
    }

    public function down(object $pdo): void
    {
    }
};
