<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        if ($this->hasTable($pdo, 'threads') && !$this->hasColumn($pdo, 'threads', 'author_name')) {
            $this->addColumn($pdo, 'threads', 'author_name', 'VARCHAR(100) NULL');
        }

        if ($this->hasTable($pdo, 'posts') && !$this->hasColumn($pdo, 'posts', 'author_name')) {
            $this->addColumn($pdo, 'posts', 'author_name', 'VARCHAR(100) NULL');
        }
    }

    public function down(object $pdo): void
    {
        if ($this->hasTable($pdo, 'threads') && $this->hasColumn($pdo, 'threads', 'author_name')) {
            $this->dropColumn($pdo, 'threads', 'author_name');
        }

        if ($this->hasTable($pdo, 'posts') && $this->hasColumn($pdo, 'posts', 'author_name')) {
            $this->dropColumn($pdo, 'posts', 'author_name');
        }
    }
};
