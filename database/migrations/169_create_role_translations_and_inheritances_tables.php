<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        if (!$this->hasTable($pdo, 'role_translations')) {
            $this->createTable($pdo, 'role_translations', function (Blueprint $table): void {
                $table->id();
                $table->integer('role_id');
                $table->string('locale', 10);
                $table->string('name', 191);
                $table->text('description')->nullable();
                $table->string('badge_text', 191)->nullable();
                $table->string('created_at', 19);
                $table->string('updated_at', 19);
                $table->unique(['role_id', 'locale']);
            });
        }

        if (!$this->hasTable($pdo, 'role_inheritances')) {
            $this->createTable($pdo, 'role_inheritances', function (Blueprint $table): void {
                $table->id();
                $table->integer('parent_role_id');
                $table->integer('child_role_id');
                $table->string('created_at', 19);
                $table->unique(['parent_role_id', 'child_role_id']);
            });
        }

        $now = date('Y-m-d H:i:s');

        $capabilities = [
            'system.root' => 'Super Administrator with complete system authority',
            'system.protected' => 'Protected system role immutable by standard administrators',
            'system.admin_access' => 'Access to the administrative control center',
        ];

        foreach ($capabilities as $slug => $desc) {
            $stmt = $pdo->prepare('SELECT id FROM permissions WHERE slug = ? LIMIT 1');
            $stmt->execute([$slug]);
            $permId = $stmt->fetchColumn();

            if (!$permId) {
                $ins = $pdo->prepare('INSERT INTO permissions (name, slug, description, created_at, updated_at) VALUES (?, ?, ?, ?, ?)');
                $name = 'seed.permissions.' . str_replace('.', '_', $slug);
                $ins->execute([$name, $slug, $desc, $now, $now]);
                $permId = (int)$pdo->lastInsertId();
            }

            if ($permId) {
                $roleStmt = $pdo->query("SELECT id FROM roles WHERE slug IN ('super_admin', 'superadmin') OR code = 'super_admin' OR is_system = 1 ORDER BY id ASC");
                $roleIds = $roleStmt ? $roleStmt->fetchAll(PDO::FETCH_COLUMN) : [];
                foreach ($roleIds as $rId) {
                    $check = $pdo->prepare('SELECT id FROM role_permissions WHERE role_id = ? AND permission_id = ? LIMIT 1');
                    $check->execute([(int)$rId, (int)$permId]);
                    if (!$check->fetchColumn()) {
                        $add = $pdo->prepare('INSERT INTO role_permissions (role_id, permission_id) VALUES (?, ?)');
                        $add->execute([(int)$rId, (int)$permId]);
                    }
                }
            }
        }

        $rolesStmt = $pdo->query('SELECT id, name, slug, code, description, badge FROM roles');
        if ($rolesStmt) {
            $existingRoles = $rolesStmt->fetchAll(PDO::FETCH_ASSOC);
            $checkTrans = $pdo->prepare('SELECT id FROM role_translations WHERE role_id = ? AND locale = ? LIMIT 1');
            $transStmt = $pdo->prepare('INSERT INTO role_translations (role_id, locale, name, description, badge_text, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?)');

            $seedMap = [
                'super_admin' => [
                    'tr' => ['name' => 'Süper Yönetici', 'description' => 'Tüm sistem yetkilerine sahip tam yetkili rol'],
                    'en' => ['name' => 'Super Administrator', 'description' => 'Root administrator role with complete access'],
                    'de' => ['name' => 'Superadministrator', 'description' => 'Hauptadministrator mit vollen Zugriffsrechten'],
                ],
                'admin' => [
                    'tr' => ['name' => 'Yönetici', 'description' => 'Forum ve topluluk yönetim yetkilerine sahip rol'],
                    'en' => ['name' => 'Administrator', 'description' => 'Manages forum content and community settings'],
                    'de' => ['name' => 'Administrator', 'description' => 'Verwaltet Forum und Community'],
                ],
                'administrator' => [
                    'tr' => ['name' => 'Yönetici', 'description' => 'Forum ve topluluk yönetim yetkilerine sahip rol'],
                    'en' => ['name' => 'Administrator', 'description' => 'Manages forum content and community settings'],
                    'de' => ['name' => 'Administrator', 'description' => 'Verwaltet Forum und Community'],
                ],
                'moderator' => [
                    'tr' => ['name' => 'Moderatör', 'description' => 'İçerik denetimi ve moderasyon yetkilerine sahip rol'],
                    'en' => ['name' => 'Moderator', 'description' => 'Community and content moderation role'],
                    'de' => ['name' => 'Moderator', 'description' => 'Moderation und Inhaltsprüfung'],
                ],
                'vip' => [
                    'tr' => ['name' => 'VIP Üye', 'description' => 'Özel ayrıcalıklara sahip topluluk üyesi'],
                    'en' => ['name' => 'VIP Member', 'description' => 'Special privileges community member'],
                    'de' => ['name' => 'VIP-Mitglied', 'description' => 'Mitglied mit besonderen Rechten'],
                ],
                'member' => [
                    'tr' => ['name' => 'Üye', 'description' => 'Standart kayıtlı forum üyesi'],
                    'en' => ['name' => 'Member', 'description' => 'Standard registered forum member'],
                    'de' => ['name' => 'Mitglied', 'description' => 'Standardmäßiges Forumsmitglied'],
                ],
                'banned' => [
                    'tr' => ['name' => 'Yasaklı', 'description' => 'Erişimi kısıtlanmış kullanıcı'],
                    'en' => ['name' => 'Banned', 'description' => 'Suspended user account'],
                    'de' => ['name' => 'Gesperrt', 'description' => 'Gesperrtes Benutzerkonto'],
                ],
                'guest' => [
                    'tr' => ['name' => 'Ziyaretçi', 'description' => 'Kayıtlı olmayan misafir kullanıcı'],
                    'en' => ['name' => 'Guest', 'description' => 'Unauthenticated visitor'],
                    'de' => ['name' => 'Gast', 'description' => 'Nicht angemeldeter Besucher'],
                ],
            ];

            foreach ($existingRoles as $r) {
                $roleId = (int)$r['id'];
                $slug = (string)($r['slug'] ?? '');
                $code = (string)($r['code'] ?? '');
                $key = isset($seedMap[$code]) ? $code : (isset($seedMap[$slug]) ? $slug : null);

                foreach (['tr', 'en', 'de'] as $loc) {
                    $checkTrans->execute([$roleId, $loc]);
                    if ($checkTrans->fetchColumn()) {
                        continue;
                    }

                    if ($key !== null && isset($seedMap[$key][$loc])) {
                        $n = $seedMap[$key][$loc]['name'];
                        $d = $seedMap[$key][$loc]['description'];
                    } else {
                        $n = (string)($r['name'] ?: $slug);
                        $d = (string)($r['description'] ?? '');
                    }
                    $badgeText = $n;
                    $transStmt->execute([$roleId, $loc, $n, $d, $badgeText, $now, $now]);
                }
            }
        }
    }

    public function down(object $pdo): void
    {
        if ($this->hasTable($pdo, 'role_inheritances')) {
            $this->dropTable($pdo, 'role_inheritances');
        }

        if ($this->hasTable($pdo, 'role_translations')) {
            $this->dropTable($pdo, 'role_translations');
        }
    }
};
