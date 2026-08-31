<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->addColumn($pdo, 'categories', 'is_active', 'TINYINT(1) DEFAULT 1');
        $this->addColumn($pdo, 'badges', 'is_active', 'TINYINT(1) DEFAULT 1');
        $this->addColumn($pdo, 'tags', 'is_active', 'TINYINT(1) DEFAULT 1');
    }

    public function down(object $pdo): void
    {
        $this->dropColumn($pdo, 'categories', 'is_active');
        $this->dropColumn($pdo, 'badges', 'is_active');
        $this->dropColumn($pdo, 'tags', 'is_active');
    }
};
