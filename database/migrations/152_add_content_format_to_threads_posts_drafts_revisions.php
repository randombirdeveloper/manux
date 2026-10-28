<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        if ($this->hasTable($pdo, 'threads')) {
            if (!$this->hasColumn($pdo, 'threads', 'content_format')) {
                $this->addColumn($pdo, 'threads', 'content_format', "VARCHAR(32) NOT NULL DEFAULT 'legacy_auto'");
            }
        }

        if ($this->hasTable($pdo, 'posts')) {
            if (!$this->hasColumn($pdo, 'posts', 'content_format')) {
                $this->addColumn($pdo, 'posts', 'content_format', "VARCHAR(32) NOT NULL DEFAULT 'legacy_auto'");
            }
        }

        if ($this->hasTable($pdo, 'thread_drafts')) {
            if (!$this->hasColumn($pdo, 'thread_drafts', 'content_format')) {
                $this->addColumn($pdo, 'thread_drafts', 'content_format', "VARCHAR(32) NOT NULL DEFAULT 'legacy_auto'");
            }
        }

        if ($this->hasTable($pdo, 'post_revisions')) {
            if (!$this->hasColumn($pdo, 'post_revisions', 'content_format')) {
                $this->addColumn($pdo, 'post_revisions', 'content_format', "VARCHAR(32) NOT NULL DEFAULT 'legacy_auto'");
            }
        }
    }

    public function down(object $pdo): void
    {
        foreach (['post_revisions', 'thread_drafts', 'posts', 'threads'] as $table) {
            if ($this->hasTable($pdo, $table)) {
                $this->dropColumn($pdo, $table, 'content_format');
            }
        }
    }
};
