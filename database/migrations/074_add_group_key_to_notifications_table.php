<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->addColumn($pdo, 'notifications', 'group_key', 'VARCHAR(64) NULL');
        $this->addIndex($pdo, 'notifications', 'idx_notifications_user_group', ['user_id', 'group_key']);
    }

    public function down(object $pdo): void
    {
        $this->dropIndex($pdo, 'notifications', 'idx_notifications_user_group');
        $this->dropColumn($pdo, 'notifications', 'group_key');
    }
};
