<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        if ($this->hasTable($pdo, 'threads')) {
            $this->addIndex($pdo, 'threads', 'idx_threads_category_pinned_created', ['category_id', 'is_pinned', 'created_at']);
        }

        if ($this->hasTable($pdo, 'posts')) {
            $this->addIndex($pdo, 'posts', 'idx_posts_thread_created_id', ['thread_id', 'created_at', 'id']);
        }

        if ($this->hasTable($pdo, 'notifications')) {
            $this->addIndex($pdo, 'notifications', 'idx_notif_user_read_created', ['user_id', 'read_at', 'created_at']);
        }

        if ($this->hasTable($pdo, 'profile_visitors')) {
            $this->addIndex($pdo, 'profile_visitors', 'idx_visitors_profile_visited', ['profile_user_id', 'visited_at']);
        }

        if ($this->hasTable($pdo, 'user_friendships')) {
            $this->addIndex($pdo, 'user_friendships', 'idx_friends_requester_status', ['requester_id', 'status', 'updated_at']);
        }
    }

    public function down(object $pdo): void
    {
        if ($this->hasTable($pdo, 'user_friendships')) {
            $this->dropIndex($pdo, 'user_friendships', 'idx_friends_requester_status');
        }

        if ($this->hasTable($pdo, 'profile_visitors')) {
            $this->dropIndex($pdo, 'profile_visitors', 'idx_visitors_profile_visited');
        }

        if ($this->hasTable($pdo, 'notifications')) {
            $this->dropIndex($pdo, 'notifications', 'idx_notif_user_read_created');
        }

        if ($this->hasTable($pdo, 'posts')) {
            $this->dropIndex($pdo, 'posts', 'idx_posts_thread_created_id');
        }

        if ($this->hasTable($pdo, 'threads')) {
            $this->dropIndex($pdo, 'threads', 'idx_threads_category_pinned_created');
        }
    }
};
