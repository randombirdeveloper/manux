<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        if ($this->hasTable($pdo, 'threads') && !$this->hasIndex($pdo, 'threads', 'idx_threads_perf_composite')) {
            $this->addIndex($pdo, 'threads', 'idx_threads_perf_composite', ['category_id', 'created_at']);
        }

        if ($this->hasTable($pdo, 'read_positions') && !$this->hasIndex($pdo, 'read_positions', 'idx_read_positions_perf_composite')) {
            $this->addIndex($pdo, 'read_positions', 'idx_read_positions_perf_composite', ['user_id', 'thread_id', 'updated_at']);
        }

        if ($this->hasTable($pdo, 'notifications') && !$this->hasIndex($pdo, 'notifications', 'idx_notifications_perf_composite')) {
            $this->addIndex($pdo, 'notifications', 'idx_notifications_perf_composite', ['user_id', 'created_at']);
        }
    }

    public function down(object $pdo): void
    {
        if ($this->hasTable($pdo, 'threads') && $this->hasIndex($pdo, 'threads', 'idx_threads_perf_composite')) {
            $this->dropIndex($pdo, 'threads', 'idx_threads_perf_composite');
        }

        if ($this->hasTable($pdo, 'read_positions') && $this->hasIndex($pdo, 'read_positions', 'idx_read_positions_perf_composite')) {
            $this->dropIndex($pdo, 'read_positions', 'idx_read_positions_perf_composite');
        }

        if ($this->hasTable($pdo, 'notifications') && $this->hasIndex($pdo, 'notifications', 'idx_notifications_perf_composite')) {
            $this->dropIndex($pdo, 'notifications', 'idx_notifications_perf_composite');
        }
    }
};
