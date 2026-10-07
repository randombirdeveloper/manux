<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->addColumn($pdo, 'categories', 'icon', 'VARCHAR(255) NULL');
        $this->addColumn($pdo, 'categories', 'icon_type', "VARCHAR(50) DEFAULT 'emoji'");
        $this->addColumn($pdo, 'categories', 'layout_type', "VARCHAR(50) DEFAULT 'large'");
        $this->addColumn($pdo, 'categories', 'order_position', 'INT DEFAULT 0');
    }

    public function down(object $pdo): void
    {
        $this->dropColumn($pdo, 'categories', 'order_position');
        $this->dropColumn($pdo, 'categories', 'layout_type');
        $this->dropColumn($pdo, 'categories', 'icon_type');
        $this->dropColumn($pdo, 'categories', 'icon');
    }
};
