<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        if ($this->hasTable($pdo, 'categories') && $this->hasColumn($pdo, 'categories', 'tenant_id')) {
            $this->addIndex($pdo, 'categories', 'idx_categories_tenant_slug', ['tenant_id', 'slug']);
        }
        if ($this->hasTable($pdo, 'threads') && $this->hasColumn($pdo, 'threads', 'tenant_id')) {
            $this->addIndex($pdo, 'threads', 'idx_threads_tenant_category', ['tenant_id', 'category_id']);
        }
        if ($this->hasTable($pdo, 'posts') && $this->hasColumn($pdo, 'posts', 'tenant_id')) {
            $this->addIndex($pdo, 'posts', 'idx_posts_tenant_thread', ['tenant_id', 'thread_id']);
        }
        if ($this->hasTable($pdo, 'tags') && $this->hasColumn($pdo, 'tags', 'tenant_id')) {
            $this->addIndex($pdo, 'tags', 'idx_tags_tenant_slug', ['tenant_id', 'slug']);
        }
        if ($this->hasTable($pdo, 'polls') && $this->hasColumn($pdo, 'polls', 'tenant_id')) {
            $this->addIndex($pdo, 'polls', 'idx_polls_tenant_thread', ['tenant_id', 'thread_id']);
        }
        if ($this->hasTable($pdo, 'conversations') && $this->hasColumn($pdo, 'conversations', 'tenant_id')) {
            $this->addIndex($pdo, 'conversations', 'idx_conversations_tenant', ['tenant_id']);
        }
        if ($this->hasTable($pdo, 'notifications') && $this->hasColumn($pdo, 'notifications', 'tenant_id')) {
            $this->addIndex($pdo, 'notifications', 'idx_notifications_tenant_user', ['tenant_id', 'user_id']);
        }
    }

    public function down(object $pdo): void
    {
        if ($this->hasTable($pdo, 'categories')) {
            $this->dropIndex($pdo, 'categories', 'idx_categories_tenant_slug');
        }
        if ($this->hasTable($pdo, 'threads')) {
            $this->dropIndex($pdo, 'threads', 'idx_threads_tenant_category');
        }
        if ($this->hasTable($pdo, 'posts')) {
            $this->dropIndex($pdo, 'posts', 'idx_posts_tenant_thread');
        }
        if ($this->hasTable($pdo, 'tags')) {
            $this->dropIndex($pdo, 'tags', 'idx_tags_tenant_slug');
        }
        if ($this->hasTable($pdo, 'polls')) {
            $this->dropIndex($pdo, 'polls', 'idx_polls_tenant_thread');
        }
        if ($this->hasTable($pdo, 'conversations')) {
            $this->dropIndex($pdo, 'conversations', 'idx_conversations_tenant');
        }
        if ($this->hasTable($pdo, 'notifications')) {
            $this->dropIndex($pdo, 'notifications', 'idx_notifications_tenant_user');
        }
    }
};
