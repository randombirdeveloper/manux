<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->addColumn($pdo, 'roles', 'code', 'VARCHAR(50) NULL');
        $this->addColumn($pdo, 'roles', 'is_default', 'TINYINT NOT NULL DEFAULT 0');
        $pdo->exec("UPDATE roles SET code = slug WHERE code IS NULL OR code = ''");
        $pdo->exec("UPDATE roles SET code = 'super_admin' WHERE slug IN ('super_admin', 'super-admin')");
        $pdo->exec("UPDATE roles SET code = 'administrator' WHERE slug IN ('admin', 'administrator')");
        $pdo->exec("UPDATE roles SET is_system = 1 WHERE code IN ('super_admin', 'administrator', 'moderator', 'banned', 'guest')");
        $pdo->exec("UPDATE roles SET is_default = 1 WHERE code = 'member'");
    }

    public function down(object $pdo): void
    {
        $this->dropColumn($pdo, 'roles', 'is_default');
        $this->dropColumn($pdo, 'roles', 'code');
    }
};
