<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        if ($this->hasTable($pdo, 'threads')) {
            if (!$this->hasColumn($pdo, 'threads', 'last_post_at')) {
                $this->addColumn($pdo, 'threads', 'last_post_at', 'DATETIME NULL');
            }
            if (!$this->hasColumn($pdo, 'threads', 'locked_at')) {
                $this->addColumn($pdo, 'threads', 'locked_at', 'DATETIME NULL');
            }
            if (!$this->hasColumn($pdo, 'threads', 'lock_reason')) {
                $this->addColumn($pdo, 'threads', 'lock_reason', 'VARCHAR(255) NULL');
            }
            if (!$this->hasColumn($pdo, 'threads', 'publication_status')) {
                $this->addColumn($pdo, 'threads', 'publication_status', "VARCHAR(32) NOT NULL DEFAULT 'published'");
            }
            if (!$this->hasColumn($pdo, 'threads', 'publish_at')) {
                $this->addColumn($pdo, 'threads', 'publish_at', 'DATETIME NULL');
            }
            if (!$this->hasColumn($pdo, 'threads', 'published_at')) {
                $this->addColumn($pdo, 'threads', 'published_at', 'DATETIME NULL');
            }
        }

        if ($this->hasTable($pdo, 'categories')) {
            if (!$this->hasColumn($pdo, 'categories', 'auto_close_after_days')) {
                $this->addColumn($pdo, 'categories', 'auto_close_after_days', 'INTEGER NOT NULL DEFAULT 0');
            }
        }

        if ($this->hasTable($pdo, 'announcements')) {
            if (!$this->hasColumn($pdo, 'announcements', 'publication_status')) {
                $this->addColumn($pdo, 'announcements', 'publication_status', "VARCHAR(32) NOT NULL DEFAULT 'published'");
            }
            if (!$this->hasColumn($pdo, 'announcements', 'publish_at')) {
                $this->addColumn($pdo, 'announcements', 'publish_at', 'DATETIME NULL');
            }
            if (!$this->hasColumn($pdo, 'announcements', 'published_at')) {
                $this->addColumn($pdo, 'announcements', 'published_at', 'DATETIME NULL');
            }
        }
    }

    public function down(object $pdo): void
    {
        if ($this->hasTable($pdo, 'announcements')) {
            $this->dropColumn($pdo, 'announcements', 'published_at');
            $this->dropColumn($pdo, 'announcements', 'publish_at');
            $this->dropColumn($pdo, 'announcements', 'publication_status');
        }

        if ($this->hasTable($pdo, 'categories')) {
            $this->dropColumn($pdo, 'categories', 'auto_close_after_days');
        }

        if ($this->hasTable($pdo, 'threads')) {
            $this->dropColumn($pdo, 'threads', 'published_at');
            $this->dropColumn($pdo, 'threads', 'publish_at');
            $this->dropColumn($pdo, 'threads', 'publication_status');
            $this->dropColumn($pdo, 'threads', 'lock_reason');
            $this->dropColumn($pdo, 'threads', 'locked_at');
            $this->dropColumn($pdo, 'threads', 'last_post_at');
        }
    }
};
