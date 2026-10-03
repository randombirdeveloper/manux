<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        if ($this->hasTable($pdo, 'thread_subscriptions')) {
            if (!$this->hasColumn($pdo, 'thread_subscriptions', 'level')) {
                $this->addColumn($pdo, 'thread_subscriptions', 'level', "VARCHAR(16) NOT NULL DEFAULT 'watching'");
            }
        }
    }

    public function down(object $pdo): void
    {
        if ($this->hasTable($pdo, 'thread_subscriptions')) {
            if ($this->hasColumn($pdo, 'thread_subscriptions', 'level')) {
                $this->dropColumn($pdo, 'thread_subscriptions', 'level');
            }
        }
    }
};
