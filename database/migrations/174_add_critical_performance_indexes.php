<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        if ($this->hasTable($pdo, 'threads')) {
            $this->addIndex($pdo, 'threads', 'idx_threads_category_deleted_created', ['category_id', 'deleted_at', 'is_pinned', 'created_at']);
            $this->addIndex($pdo, 'threads', 'idx_threads_user_created', ['user_id', 'created_at']);
        }

        if ($this->hasTable($pdo, 'posts')) {
            $this->addIndex($pdo, 'posts', 'idx_posts_thread_deleted_created', ['thread_id', 'deleted_at', 'created_at']);
            $this->addIndex($pdo, 'posts', 'idx_posts_user_created', ['user_id', 'created_at']);
        }
    }

    public function down(object $pdo): void
    {
        if ($this->hasTable($pdo, 'threads')) {
            $this->dropIndex($pdo, 'threads', 'idx_threads_category_deleted_created');
            $this->dropIndex($pdo, 'threads', 'idx_threads_user_created');
        }

        if ($this->hasTable($pdo, 'posts')) {
            $this->dropIndex($pdo, 'posts', 'idx_posts_thread_deleted_created');
            $this->dropIndex($pdo, 'posts', 'idx_posts_user_created');
        }
    }
};
