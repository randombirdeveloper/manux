<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_threads_category_created ON threads (category_id, created_at)");
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_threads_user ON threads (user_id)");
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_posts_thread ON posts (thread_id)");
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_posts_user ON posts (user_id)");
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_outbox_processed_created ON outbox_messages (processed, created_at)");
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_notifications_user_read ON notifications (user_id, read_at)");
    }

    public function down(object $pdo): void
    {
        $pdo->exec("DROP INDEX IF EXISTS idx_threads_category_created");
        $pdo->exec("DROP INDEX IF EXISTS idx_threads_user");
        $pdo->exec("DROP INDEX IF EXISTS idx_posts_thread");
        $pdo->exec("DROP INDEX IF EXISTS idx_posts_user");
        $pdo->exec("DROP INDEX IF EXISTS idx_outbox_processed_created");
        $pdo->exec("DROP INDEX IF EXISTS idx_notifications_user_read");
    }
};
