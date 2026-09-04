<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->addColumn($pdo, 'threads', 'is_private', 'TINYINT(1) NOT NULL DEFAULT 0');
        $this->addColumn($pdo, 'threads', 'participants', 'TEXT NULL');
    }

    public function down(object $pdo): void
    {
        $this->dropColumn($pdo, 'threads', 'is_private');
        $this->dropColumn($pdo, 'threads', 'participants');
    }
};
