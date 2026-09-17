<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'notification_deliveries', function (Blueprint $table): void {
            $table->id();
            $table->string('tenant_id', 64)->default('default');
            $table->integer('user_id');
            $table->string('channel', 32);
            $table->string('period_key', 64);
            $table->string('status', 32)->default('sent');
            $table->dateTime('sent_at');
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
            $table->unique(['tenant_id', 'user_id', 'channel', 'period_key'], 'uniq_notif_deliveries');
            $table->index(['user_id', 'channel']);
        });

        if ($this->hasTable($pdo, 'notification_preferences')) {
            $this->addColumn($pdo, 'notification_preferences', 'quiet_hours_enabled', 'INTEGER NOT NULL DEFAULT 0');
            $this->addColumn($pdo, 'notification_preferences', 'quiet_hours_start', 'VARCHAR(10) NULL');
            $this->addColumn($pdo, 'notification_preferences', 'quiet_hours_end', 'VARCHAR(10) NULL');
            $this->addColumn($pdo, 'notification_preferences', 'tenant_id', "VARCHAR(64) NOT NULL DEFAULT 'default'");
        }
    }

    public function down(object $pdo): void
    {
        if ($this->hasTable($pdo, 'notification_preferences')) {
            $this->dropColumn($pdo, 'notification_preferences', 'tenant_id');
            $this->dropColumn($pdo, 'notification_preferences', 'quiet_hours_end');
            $this->dropColumn($pdo, 'notification_preferences', 'quiet_hours_start');
            $this->dropColumn($pdo, 'notification_preferences', 'quiet_hours_enabled');
        }

        $this->dropTableIfExists($pdo, 'notification_deliveries');
    }
};
