<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'media_sync_logs', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 64)->default('default');
            $table->integer('user_id');
            $table->string('provider', 32);
            $table->string('direction', 16)->default('import');
            $table->integer('items_synced')->default(0);
            $table->integer('items_conflicted')->default(0);
            $table->string('status', 32)->default('completed');
            $table->text('details')->nullable();
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
            $table->dateTime('updated_at')->default('CURRENT_TIMESTAMP');
            $table->index(['tenant_id', 'user_id', 'provider'], 'idx_media_sync_user_prov');
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'media_sync_logs');
    }
};
