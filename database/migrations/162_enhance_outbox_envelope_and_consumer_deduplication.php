<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        if ($this->hasTable($pdo, 'outbox_messages')) {
            $this->addColumn($pdo, 'outbox_messages', 'schema_version', 'INT NOT NULL DEFAULT 1');
            $this->addColumn($pdo, 'outbox_messages', 'aggregate_type', 'VARCHAR(100) NULL');
            $this->addColumn($pdo, 'outbox_messages', 'aggregate_id', 'VARCHAR(64) NULL');
            $this->addColumn($pdo, 'outbox_messages', 'correlation_id', 'VARCHAR(64) NULL');
            $this->addColumn($pdo, 'outbox_messages', 'causation_id', 'VARCHAR(64) NULL');
            $this->addColumn($pdo, 'outbox_messages', 'claim_token', 'VARCHAR(64) NULL');
            $this->addColumn($pdo, 'outbox_messages', 'lease_expires_at', 'DATETIME NULL');
            $this->addColumn($pdo, 'outbox_messages', 'error_class', 'VARCHAR(255) NULL');

            $this->addIndex($pdo, 'outbox_messages', 'idx_outbox_claim_lookup', ['status', 'available_at', 'lease_expires_at']);
        }

        if (!$this->hasTable($pdo, 'outbox_consumer_acknowledgements')) {
            $this->createTable($pdo, 'outbox_consumer_acknowledgements', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id', 64)->default('default');
                $table->string('event_id', 64);
                $table->string('consumer_key', 128);
                $table->dateTime('processed_at');
            });
            $this->addUniqueIndex($pdo, 'outbox_consumer_acknowledgements', 'uniq_outbox_consumer_ack', ['tenant_id', 'event_id', 'consumer_key']);
        }
    }

    public function down(object $pdo): void
    {
        if ($this->hasTable($pdo, 'outbox_consumer_acknowledgements')) {
            $this->dropTable($pdo, 'outbox_consumer_acknowledgements');
        }

        if ($this->hasTable($pdo, 'outbox_messages')) {
            $this->dropIndex($pdo, 'outbox_messages', 'idx_outbox_claim_lookup');
            $this->dropColumn($pdo, 'outbox_messages', 'error_class');
            $this->dropColumn($pdo, 'outbox_messages', 'lease_expires_at');
            $this->dropColumn($pdo, 'outbox_messages', 'claim_token');
            $this->dropColumn($pdo, 'outbox_messages', 'causation_id');
            $this->dropColumn($pdo, 'outbox_messages', 'correlation_id');
            $this->dropColumn($pdo, 'outbox_messages', 'aggregate_id');
            $this->dropColumn($pdo, 'outbox_messages', 'aggregate_type');
            $this->dropColumn($pdo, 'outbox_messages', 'schema_version');
        }
    }
};
