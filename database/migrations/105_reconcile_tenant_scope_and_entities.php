<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        if ($this->hasTable($pdo, 'thread_drafts')) {
            $this->addColumn($pdo, 'thread_drafts', 'tenant_id', "VARCHAR(64) NOT NULL DEFAULT 'default'");
            $this->addColumn($pdo, 'thread_drafts', 'target_id', 'INTEGER NULL');
            $this->addColumn($pdo, 'thread_drafts', 'revision', 'INTEGER NOT NULL DEFAULT 1');
            $this->addColumn($pdo, 'thread_drafts', 'status', "VARCHAR(32) NOT NULL DEFAULT 'saved'");
            $this->addIndex($pdo, 'thread_drafts', 'idx_drafts_tenant_user', ['tenant_id', 'user_id', 'draft_type']);
        }

        if ($this->hasTable($pdo, 'bookmarks')) {
            $this->addColumn($pdo, 'bookmarks', 'tenant_id', "VARCHAR(64) NOT NULL DEFAULT 'default'");
            $this->addIndex($pdo, 'bookmarks', 'idx_bookmarks_tenant_user', ['tenant_id', 'user_id']);
        }

        if ($this->hasTable($pdo, 'thread_subscriptions')) {
            $this->addColumn($pdo, 'thread_subscriptions', 'tenant_id', "VARCHAR(64) NOT NULL DEFAULT 'default'");
            $this->addIndex($pdo, 'thread_subscriptions', 'idx_subscriptions_tenant_user', ['tenant_id', 'user_id']);
        }
    }

    public function down(object $pdo): void
    {
        if ($this->hasTable($pdo, 'thread_subscriptions')) {
            $this->dropIndex($pdo, 'thread_subscriptions', 'idx_subscriptions_tenant_user');
            $this->dropColumn($pdo, 'thread_subscriptions', 'tenant_id');
        }

        if ($this->hasTable($pdo, 'bookmarks')) {
            $this->dropIndex($pdo, 'bookmarks', 'idx_bookmarks_tenant_user');
            $this->dropColumn($pdo, 'bookmarks', 'tenant_id');
        }

        if ($this->hasTable($pdo, 'thread_drafts')) {
            $this->dropIndex($pdo, 'thread_drafts', 'idx_drafts_tenant_user');
            $this->dropColumn($pdo, 'thread_drafts', 'status');
            $this->dropColumn($pdo, 'thread_drafts', 'revision');
            $this->dropColumn($pdo, 'thread_drafts', 'target_id');
            $this->dropColumn($pdo, 'thread_drafts', 'tenant_id');
        }
    }
};
