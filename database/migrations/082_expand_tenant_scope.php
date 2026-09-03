<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    private const TABLES = [
        'categories',
        'threads',
        'posts',
        'tags',
        'polls',
        'conversations',
        'notifications',
        'reports',
        'attachments',
        'audit_logs',
    ];

    public function up(object $pdo): void
    {
        foreach (self::TABLES as $table) {
            if ($this->hasTable($pdo, $table)) {
                $this->addColumn($pdo, $table, 'tenant_id', 'INT NULL');
            }
        }
    }

    public function down(object $pdo): void
    {
        foreach (self::TABLES as $table) {
            if ($this->hasTable($pdo, $table)) {
                $this->dropColumn($pdo, $table, 'tenant_id');
            }
        }
    }
};
