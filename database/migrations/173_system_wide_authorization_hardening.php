<?php

declare(strict_types=1);

use App\Database\Migration;

return new class () extends Migration {
    public function up(object $pdo): void
    {

        if ($this->hasTable($pdo, 'personal_access_tokens')) {
            if (!$this->hasColumn($pdo, 'personal_access_tokens', 'tenant_id')) {
                $this->addColumn($pdo, 'personal_access_tokens', 'tenant_id', 'INT NULL');
            }
            if (!$this->hasIndex($pdo, 'personal_access_tokens', 'idx_pat_tenant_id')) {
                $this->addIndex($pdo, 'personal_access_tokens', 'idx_pat_tenant_id', ['tenant_id']);
            }

            $now = date('Y-m-d H:i:s');
            $revokeStmt = $pdo->prepare('UPDATE personal_access_tokens SET revoked_at = :revoked WHERE revoked_at IS NULL');
            $revokeStmt->execute(['revoked' => $now]);
        }

        if ($this->hasTable($pdo, 'permissions')) {
            $permissionCatalog = [
                'system.root', 'system.protected', 'system.admin_access', 'system.logs', 'system.backups',
                'settings.view', 'settings.edit', 'system.settings', 'migration.manage',
                'plugin.view', 'plugin.manage', 'theme.view', 'theme.customize', 'theme.install',
                'theme.pagebuilder.use', 'theme.pagebuilder.publish', 'language.view', 'language.edit',
                'thread.view', 'thread.create', 'thread.edit', 'thread.edit_any', 'thread.delete',
                'thread.delete_any', 'thread.lock', 'thread.pin', 'post.view', 'post.create',
                'post.edit', 'post.edit_any', 'post.delete', 'post.delete_any', 'post.react',
                'category.view', 'category.create', 'category.edit', 'category.delete',
                'member.view', 'member.create', 'member.edit', 'member.delete', 'member.edit_role',
                'role.view', 'role.create', 'role.edit', 'role.delete', 'pm.send', 'pm.view_all',
                'moderation.view', 'moderation.act', 'moderation.ban', 'moderation.view_audit',
                'clubs.view', 'clubs.create', 'clubs.manage', 'clubs.review',
                'feed.discover.view', 'knowledge.view', 'knowledge.create', 'knowledge.manage',
                'profiles.view_private', 'tags.create',
                'admin.builder', 'admin.themes', 'admin.plugins', 'admin.languages',
                'admin.categories', 'admin.topics', 'admin.members', 'admin.roles',
                'admin.contact', 'admin.social', 'admin.private_messages', 'admin.settings',
            ];

            $hasCreatedAt = $this->hasColumn($pdo, 'permissions', 'created_at');
            $hasUpdatedAt = $this->hasColumn($pdo, 'permissions', 'updated_at');

            $selectPerm = $pdo->prepare('SELECT id FROM permissions WHERE slug = :slug');
            $insertPermSql = 'INSERT INTO permissions (name, slug' . ($hasCreatedAt ? ', created_at' : '') . ($hasUpdatedAt ? ', updated_at' : '') . ') VALUES (:name, :slug' . ($hasCreatedAt ? ', :created_at' : '') . ($hasUpdatedAt ? ', :updated_at' : '') . ')';
            $insertPerm = $pdo->prepare($insertPermSql);

            $permissionIds = [];
            $now = date('Y-m-d H:i:s');

            foreach ($permissionCatalog as $slug) {
                $selectPerm->execute(['slug' => $slug]);
                $permId = $selectPerm->fetchColumn();

                if ($permId === false || $permId === null) {
                    $name = 'seed.permissions.' . str_replace('.', '_', $slug);
                    $params = [
                        'name' => $name,
                        'slug' => $slug,
                    ];
                    if ($hasCreatedAt) {
                        $params['created_at'] = $now;
                    }
                    if ($hasUpdatedAt) {
                        $params['updated_at'] = $now;
                    }
                    $insertPerm->execute($params);
                    $permId = (int)$pdo->lastInsertId();
                } else {
                    $permId = (int)$permId;
                }

                $permissionIds[$slug] = $permId;
            }

            if ($this->hasTable($pdo, 'roles') && $this->hasTable($pdo, 'role_permissions')) {
                $roles = $pdo->query('SELECT id, slug, code FROM roles')->fetchAll(PDO::FETCH_ASSOC);

                $guestSlugs = [
                    'thread.view', 'post.view', 'category.view', 'member.view', 'feed.discover.view', 'knowledge.view',
                ];

                $memberSlugs = array_merge($guestSlugs, [
                    'thread.create', 'thread.edit', 'thread.delete', 'post.create', 'post.edit', 'post.delete',
                    'post.react', 'pm.send', 'clubs.view', 'clubs.create', 'tags.create',
                ]);

                $moderatorSlugs = array_merge($memberSlugs, [
                    'thread.edit_any', 'thread.delete_any', 'thread.lock', 'thread.pin',
                    'post.edit_any', 'post.delete_any', 'moderation.view', 'moderation.act',
                    'moderation.ban', 'moderation.view_audit', 'clubs.manage', 'clubs.review',
                    'knowledge.create', 'knowledge.manage',
                ]);

                $checkRp = $pdo->prepare('SELECT 1 FROM role_permissions WHERE role_id = :role_id AND permission_id = :permission_id');
                $insertRp = $pdo->prepare('INSERT INTO role_permissions (role_id, permission_id) VALUES (:role_id, :permission_id)');

                foreach ($roles as $role) {
                    $roleId = (int)$role['id'];
                    $code = (string)($role['code'] ?? $role['slug'] ?? '');

                    foreach ($permissionCatalog as $slug) {
                        $permId = $permissionIds[$slug] ?? null;
                        if ($permId === null) {
                            continue;
                        }

                        $allow = match ($code) {
                            'super_admin' => true,
                            'administrator', 'admin' => $slug !== 'system.root',
                            'moderator' => in_array($slug, $moderatorSlugs, true),
                            'member', 'vip' => in_array($slug, $memberSlugs, true),
                            'guest' => in_array($slug, $guestSlugs, true),
                            default => false,
                        };

                        if ($allow) {
                            $checkRp->execute(['role_id' => $roleId, 'permission_id' => $permId]);
                            if ($checkRp->fetchColumn() === false) {
                                $insertRp->execute(['role_id' => $roleId, 'permission_id' => $permId]);
                            }
                        }
                    }
                }
            }
        }
    }

    public function down(object $pdo): void
    {
        if ($this->hasTable($pdo, 'personal_access_tokens') && $this->hasColumn($pdo, 'personal_access_tokens', 'tenant_id')) {
            $this->dropIndex($pdo, 'personal_access_tokens', 'idx_pat_tenant_id');
            $this->dropColumn($pdo, 'personal_access_tokens', 'tenant_id');
        }
    }
};
