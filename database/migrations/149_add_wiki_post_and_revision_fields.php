<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        if ($this->hasTable($pdo, 'posts')) {
            if (!$this->hasColumn($pdo, 'posts', 'is_wiki')) {
                $this->addColumn($pdo, 'posts', 'is_wiki', 'INTEGER NOT NULL DEFAULT 0');
            }
            if (!$this->hasColumn($pdo, 'posts', 'wiki_locked')) {
                $this->addColumn($pdo, 'posts', 'wiki_locked', 'INTEGER NOT NULL DEFAULT 0');
            }
            if (!$this->hasColumn($pdo, 'posts', 'last_edited_by')) {
                $this->addColumn($pdo, 'posts', 'last_edited_by', 'INTEGER NULL');
            }
            if (!$this->hasColumn($pdo, 'posts', 'version')) {
                $this->addColumn($pdo, 'posts', 'version', 'INTEGER NOT NULL DEFAULT 1');
            }
        }
    }

    public function down(object $pdo): void
    {
        if ($this->hasTable($pdo, 'posts')) {
            $this->dropColumn($pdo, 'posts', 'version');
            $this->dropColumn($pdo, 'posts', 'last_edited_by');
            $this->dropColumn($pdo, 'posts', 'wiki_locked');
            $this->dropColumn($pdo, 'posts', 'is_wiki');
        }
    }
};
