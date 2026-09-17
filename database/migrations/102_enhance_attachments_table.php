<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        if (!$this->hasTable($pdo, 'attachments')) {
            return;
        }

        $this->addColumn($pdo, 'attachments', 'original_name', 'VARCHAR(255) NULL');
        $this->addColumn($pdo, 'attachments', 'extension', 'VARCHAR(20) NULL');
        $this->addColumn($pdo, 'attachments', 'is_image', 'TINYINT(1) NOT NULL DEFAULT 0');
        $this->addColumn($pdo, 'attachments', 'thumbnail_path', 'VARCHAR(255) NULL');
        $this->addColumn($pdo, 'attachments', 'sort_order', 'INT NOT NULL DEFAULT 0');
        $this->addColumn($pdo, 'attachments', 'status', "VARCHAR(20) NOT NULL DEFAULT 'active'");
        $this->addColumn($pdo, 'attachments', 'updated_at', 'DATETIME NULL');

        $this->addIndex($pdo, 'attachments', 'idx_attachments_thread_status', ['thread_id', 'status']);
        $this->addIndex($pdo, 'attachments', 'idx_attachments_post_status', ['post_id', 'status']);
        $this->addIndex($pdo, 'attachments', 'idx_attachments_user_status', ['user_id', 'status']);
    }

    public function down(object $pdo): void
    {
        if (!$this->hasTable($pdo, 'attachments')) {
            return;
        }

        $this->dropIndex($pdo, 'attachments', 'idx_attachments_user_status');
        $this->dropIndex($pdo, 'attachments', 'idx_attachments_post_status');
        $this->dropIndex($pdo, 'attachments', 'idx_attachments_thread_status');

        $this->dropColumn($pdo, 'attachments', 'updated_at');
        $this->dropColumn($pdo, 'attachments', 'status');
        $this->dropColumn($pdo, 'attachments', 'sort_order');
        $this->dropColumn($pdo, 'attachments', 'thumbnail_path');
        $this->dropColumn($pdo, 'attachments', 'is_image');
        $this->dropColumn($pdo, 'attachments', 'extension');
        $this->dropColumn($pdo, 'attachments', 'original_name');
    }
};
