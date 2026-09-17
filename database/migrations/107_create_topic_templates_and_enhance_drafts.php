<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'topic_templates', function (Blueprint $table): void {
            $table->id();
            $table->string('tenant_id', 64)->default('default');
            $table->integer('category_id');
            $table->string('type', 32)->default('discussion');
            $table->string('title', 255);
            $table->text('template_content');
            $table->integer('is_default')->default(0);
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
            $table->dateTime('updated_at')->default('CURRENT_TIMESTAMP');
            $table->unique(['tenant_id', 'category_id', 'type'], 'uniq_topic_templates');
            $table->index(['category_id', 'is_default']);
        });

        $this->createTable($pdo, 'idempotency_keys', function (Blueprint $table): void {
            $table->id();
            $table->string('tenant_id', 64)->default('default');
            $table->integer('user_id');
            $table->string('key', 128);
            $table->text('response_json');
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
            $table->unique(['tenant_id', 'user_id', 'key'], 'uniq_idempotency_keys');
            $table->index(['created_at']);
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'idempotency_keys');
        $this->dropTableIfExists($pdo, 'topic_templates');
    }
};
