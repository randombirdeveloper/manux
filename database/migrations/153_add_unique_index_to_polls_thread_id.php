<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        if ($this->hasTable($pdo, 'polls') && $this->hasColumn($pdo, 'polls', 'thread_id')) {
            $this->addUniqueIndex($pdo, 'polls', 'idx_polls_unique_thread_id', ['thread_id']);
        }
    }

    public function down(object $pdo): void
    {
        if ($this->hasTable($pdo, 'polls')) {
            $this->dropIndex($pdo, 'polls', 'idx_polls_unique_thread_id');
        }
    }
};
