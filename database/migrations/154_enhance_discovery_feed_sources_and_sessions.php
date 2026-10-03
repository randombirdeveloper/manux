<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        if ($this->hasTable($pdo, 'feed_sessions')) {
            if (!$this->hasColumn($pdo, 'feed_sessions', 'source')) {
                $this->addColumn($pdo, 'feed_sessions', 'source', "VARCHAR(32) NOT NULL DEFAULT 'all'");
            }
            if (!$this->hasColumn($pdo, 'feed_sessions', 'sort')) {
                $this->addColumn($pdo, 'feed_sessions', 'sort', "VARCHAR(32) NOT NULL DEFAULT 'for_you'");
            }
            $this->addIndex($pdo, 'feed_sessions', 'idx_feed_sessions_source_sort', ['tenant_id', 'source', 'sort']);
        }

        if ($this->hasTable($pdo, 'feed_session_items')) {
            if (!$this->hasColumn($pdo, 'feed_session_items', 'content_type')) {
                $this->addColumn($pdo, 'feed_session_items', 'content_type', "VARCHAR(32) NOT NULL DEFAULT 'thread'");
            }
            if (!$this->hasColumn($pdo, 'feed_session_items', 'content_id')) {
                $this->addColumn($pdo, 'feed_session_items', 'content_id', "INTEGER NOT NULL DEFAULT 0");
            }
            assert($pdo instanceof \PDO || $pdo instanceof \App\Database\MemoryPdo || $pdo instanceof \App\Database\MigrationDatabase);
            $pdo->exec("UPDATE feed_session_items SET content_type = 'thread', content_id = thread_id WHERE content_id = 0 AND thread_id > 0");
            $this->addIndex($pdo, 'feed_session_items', 'idx_feed_items_content_lookup', ['session_id', 'content_type', 'content_id']);
        }
    }

    public function down(object $pdo): void
    {
        if ($this->hasTable($pdo, 'feed_session_items')) {
            $this->dropIndex($pdo, 'feed_session_items', 'idx_feed_items_content_lookup');
            $this->dropColumn($pdo, 'feed_session_items', 'content_id');
            $this->dropColumn($pdo, 'feed_session_items', 'content_type');
        }

        if ($this->hasTable($pdo, 'feed_sessions')) {
            $this->dropIndex($pdo, 'feed_sessions', 'idx_feed_sessions_source_sort');
            $this->dropColumn($pdo, 'feed_sessions', 'sort');
            $this->dropColumn($pdo, 'feed_sessions', 'source');
        }
    }
};
