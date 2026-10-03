<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        if ($this->hasTable($pdo, 'outbox_messages')) {
            $this->addColumn($pdo, 'outbox_messages', 'event_id', 'VARCHAR(64) NULL');
            $this->addColumn($pdo, 'outbox_messages', 'tenant_id', "VARCHAR(64) NOT NULL DEFAULT 'default'");
            $this->addColumn($pdo, 'outbox_messages', 'attempts', 'INT NOT NULL DEFAULT 0');
            $this->addColumn($pdo, 'outbox_messages', 'available_at', 'DATETIME NULL');
            $this->addColumn($pdo, 'outbox_messages', 'error', 'TEXT NULL');

            $this->addIndex($pdo, 'outbox_messages', 'idx_outbox_tenant_status', ['tenant_id', 'status']);
            $this->addIndex($pdo, 'outbox_messages', 'idx_outbox_status_available', ['status', 'available_at']);
        }
    }

    public function down(object $pdo): void
    {
        if ($this->hasTable($pdo, 'outbox_messages')) {
            $this->dropIndex($pdo, 'outbox_messages', 'idx_outbox_status_available');
            $this->dropIndex($pdo, 'outbox_messages', 'idx_outbox_tenant_status');

            $this->dropColumn($pdo, 'outbox_messages', 'error');
            $this->dropColumn($pdo, 'outbox_messages', 'available_at');
            $this->dropColumn($pdo, 'outbox_messages', 'attempts');
            $this->dropColumn($pdo, 'outbox_messages', 'tenant_id');
            $this->dropColumn($pdo, 'outbox_messages', 'event_id');
        }
    }
};
