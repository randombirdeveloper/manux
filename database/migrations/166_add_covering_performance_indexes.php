<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        if ($this->hasTable($pdo, 'threads')) {
            $this->addIndex($pdo, 'threads', 'idx_threads_covering_feed', ['category_id', 'is_pinned', 'last_post_at']);
        }

        if ($this->hasTable($pdo, 'posts')) {
            $this->addIndex($pdo, 'posts', 'idx_posts_covering_thread', ['thread_id', 'is_solution', 'created_at']);
        }

        if ($this->hasTable($pdo, 'notifications')) {
            $this->addIndex($pdo, 'notifications', 'idx_notifications_covering_user', ['user_id', 'is_read', 'created_at']);
        }
    }

    public function down(object $pdo): void
    {
        if ($this->hasTable($pdo, 'notifications')) {
            $this->dropIndex($pdo, 'notifications', 'idx_notifications_covering_user');
        }

        if ($this->hasTable($pdo, 'posts')) {
            $this->dropIndex($pdo, 'posts', 'idx_posts_covering_thread');
        }

        if ($this->hasTable($pdo, 'threads')) {
            $this->dropIndex($pdo, 'threads', 'idx_threads_covering_feed');
        }
    }
};
