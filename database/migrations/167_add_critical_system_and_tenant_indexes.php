<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        if ($this->hasTable($pdo, 'votes')) {
            $this->addIndex($pdo, 'votes', 'idx_votes_votable_target', ['votable_type', 'votable_id']);
            $this->addIndex($pdo, 'votes', 'idx_votes_user_votable', ['user_id', 'votable_type', 'votable_id']);
        }

        if ($this->hasTable($pdo, 'thread_tags')) {
            $this->addIndex($pdo, 'thread_tags', 'idx_thread_tags_tag_id', ['tag_id', 'thread_id']);
        }

        if ($this->hasTable($pdo, 'thread_subscriptions')) {
            $this->addIndex($pdo, 'thread_subscriptions', 'idx_thread_subs_thread_id', ['thread_id', 'user_id']);
        }

        if ($this->hasTable($pdo, 'users')) {
            $this->addIndex($pdo, 'users', 'idx_users_role_id', ['role_id']);
            $this->addIndex($pdo, 'users', 'idx_users_reputation', ['reputation']);
        }

        if ($this->hasTable($pdo, 'audit_logs')) {
            $this->addIndex($pdo, 'audit_logs', 'idx_audit_logs_entity', ['entity_type', 'entity_id']);
            $this->addIndex($pdo, 'audit_logs', 'idx_audit_logs_created', ['created_at']);
        }

        if ($this->hasTable($pdo, 'reports')) {
            $this->addIndex($pdo, 'reports', 'idx_reports_target', ['target_type', 'target_id']);
        }

        if ($this->hasTable($pdo, 'threads')) {
            $this->addIndex($pdo, 'threads', 'idx_threads_soft_del_cat', ['category_id', 'deleted_at', 'created_at']);
        }

        if ($this->hasTable($pdo, 'posts')) {
            $this->addIndex($pdo, 'posts', 'idx_posts_soft_del_thread', ['thread_id', 'deleted_at', 'created_at']);
        }
    }

    public function down(object $pdo): void
    {
        if ($this->hasTable($pdo, 'posts')) {
            $this->dropIndex($pdo, 'posts', 'idx_posts_soft_del_thread');
        }

        if ($this->hasTable($pdo, 'threads')) {
            $this->dropIndex($pdo, 'threads', 'idx_threads_soft_del_cat');
        }

        if ($this->hasTable($pdo, 'reports')) {
            $this->dropIndex($pdo, 'reports', 'idx_reports_target');
        }

        if ($this->hasTable($pdo, 'audit_logs')) {
            $this->dropIndex($pdo, 'audit_logs', 'idx_audit_logs_created');
            $this->dropIndex($pdo, 'audit_logs', 'idx_audit_logs_entity');
        }

        if ($this->hasTable($pdo, 'users')) {
            $this->dropIndex($pdo, 'users', 'idx_users_reputation');
            $this->dropIndex($pdo, 'users', 'idx_users_role_id');
        }

        if ($this->hasTable($pdo, 'thread_subscriptions')) {
            $this->dropIndex($pdo, 'thread_subscriptions', 'idx_thread_subs_thread_id');
        }

        if ($this->hasTable($pdo, 'thread_tags')) {
            $this->dropIndex($pdo, 'thread_tags', 'idx_thread_tags_tag_id');
        }

        if ($this->hasTable($pdo, 'votes')) {
            $this->dropIndex($pdo, 'votes', 'idx_votes_user_votable');
            $this->dropIndex($pdo, 'votes', 'idx_votes_votable_target');
        }
    }
};
