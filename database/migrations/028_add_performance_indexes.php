<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->addIndex($pdo, 'threads', 'idx_threads_category_created', ['category_id', 'created_at']);
        $this->addIndex($pdo, 'threads', 'idx_threads_user', ['user_id']);
        $this->addIndex($pdo, 'posts', 'idx_posts_thread', ['thread_id']);
        $this->addIndex($pdo, 'posts', 'idx_posts_user', ['user_id']);
        $this->addIndex($pdo, 'outbox_messages', 'idx_outbox_status_created', ['status', 'created_at']);
        $this->addIndex($pdo, 'notifications', 'idx_notifications_user_read', ['user_id', 'read_at']);
    }

    public function down(object $pdo): void
    {
        $this->dropIndex($pdo, 'notifications', 'idx_notifications_user_read');
        $this->dropIndex($pdo, 'outbox_messages', 'idx_outbox_status_created');
        $this->dropIndex($pdo, 'posts', 'idx_posts_user');
        $this->dropIndex($pdo, 'posts', 'idx_posts_thread');
        $this->dropIndex($pdo, 'threads', 'idx_threads_user');
        $this->dropIndex($pdo, 'threads', 'idx_threads_category_created');
    }
};
