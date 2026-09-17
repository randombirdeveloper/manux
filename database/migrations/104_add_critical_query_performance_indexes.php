<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        if ($this->hasTable($pdo, 'posts')) {
            $this->addIndex($pdo, 'posts', 'idx_posts_thread_id_lookup', ['thread_id', 'id']);
        }

        if ($this->hasTable($pdo, 'notifications')) {
            $this->addIndex($pdo, 'notifications', 'idx_notif_user_is_read_id', ['user_id', 'is_read', 'id']);
        }

        if ($this->hasTable($pdo, 'threads')) {
            $this->addIndex($pdo, 'threads', 'idx_threads_category_private_id', ['category_id', 'is_private', 'id']);
        }

        if ($this->hasTable($pdo, 'read_positions')) {
            $this->addIndex($pdo, 'read_positions', 'idx_read_pos_user_thread_tenant', ['user_id', 'thread_id', 'tenant_id']);
        }
    }

    public function down(object $pdo): void
    {
        if ($this->hasTable($pdo, 'read_positions')) {
            $this->dropIndex($pdo, 'read_positions', 'idx_read_pos_user_thread_tenant');
        }

        if ($this->hasTable($pdo, 'threads')) {
            $this->dropIndex($pdo, 'threads', 'idx_threads_category_private_id');
        }

        if ($this->hasTable($pdo, 'notifications')) {
            $this->dropIndex($pdo, 'notifications', 'idx_notif_user_is_read_id');
        }

        if ($this->hasTable($pdo, 'posts')) {
            $this->dropIndex($pdo, 'posts', 'idx_posts_thread_id_lookup');
        }
    }
};
