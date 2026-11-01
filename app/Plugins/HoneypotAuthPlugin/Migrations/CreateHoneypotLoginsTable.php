<?php

declare(strict_types=1);

namespace App\Plugins\HoneypotAuthPlugin\Migrations;

use App\Database\Migration;
use PDO;

class CreateHoneypotLoginsTable extends Migration
{
    public function up(object $pdo): void
    {
        assert($pdo instanceof PDO || $pdo instanceof \App\Database\MemoryPdo || $pdo instanceof \App\Database\MigrationDatabase);
        $dialect = $this->dialect($pdo);
        $idDef = $dialect->autoIncrementPrimaryKeySql();
        $opts = $dialect->tableOptionsSql();

        $pdo->exec("CREATE TABLE IF NOT EXISTS honeypot_login_attempts (
            id {$idDef},
            username_attempted VARCHAR(255) NOT NULL,
            password_attempted VARCHAR(255) NOT NULL,
            ip_address VARCHAR(45) NOT NULL,
            user_agent TEXT NULL,
            created_at VARCHAR(19) NOT NULL
        ){$opts}");
    }

    public function down(object $pdo): void
    {
        assert($pdo instanceof PDO || $pdo instanceof \App\Database\MemoryPdo || $pdo instanceof \App\Database\MigrationDatabase);
        $this->dropTableIfExists($pdo, 'honeypot_login_attempts');
    }
}
