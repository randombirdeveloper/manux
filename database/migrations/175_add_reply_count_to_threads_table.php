<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        if ($this->hasTable($pdo, 'threads')) {
            $this->addColumn($pdo, 'threads', 'reply_count', 'INTEGER NOT NULL DEFAULT 0');
            $this->addIndex($pdo, 'threads', 'idx_threads_reply_count', ['reply_count']);

            if ($this->hasTable($pdo, 'posts')) {
                $pdo->exec('UPDATE `threads` SET `reply_count` = COALESCE((SELECT CASE WHEN COUNT(*) > 1 THEN COUNT(*) - 1 ELSE 0 END FROM `posts` WHERE `posts`.`thread_id` = `threads`.`id` AND `posts`.`deleted_at` IS NULL), 0)');
            }
        }
    }

    public function down(object $pdo): void
    {
        if ($this->hasTable($pdo, 'threads')) {
            $this->dropIndex($pdo, 'threads', 'idx_threads_reply_count');
            $this->dropColumn($pdo, 'threads', 'reply_count');
        }
    }
};
