<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'bookmark_collections', function (Blueprint $table): void {
            $table->id();
            $table->string('tenant_id', 64)->default('default');
            $table->integer('user_id');
            $table->string('name', 80);
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
            $table->dateTime('updated_at')->default('CURRENT_TIMESTAMP');
            $table->index(['tenant_id', 'user_id'], 'idx_bmark_coll_tenant_user');
        });

        $this->createTable($pdo, 'bookmark_collection_items', function (Blueprint $table): void {
            $table->id();
            $table->string('tenant_id', 64)->default('default');
            $table->integer('collection_id');
            $table->integer('user_id');
            $table->integer('thread_id');
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
            $table->unique(['collection_id', 'thread_id'], 'uniq_coll_item');
            $table->index(['user_id', 'thread_id'], 'idx_coll_item_user_thread');
        });

        $this->createTable($pdo, 'bookmark_notes', function (Blueprint $table): void {
            $table->id();
            $table->string('tenant_id', 64)->default('default');
            $table->integer('user_id');
            $table->integer('thread_id');
            $table->text('note');
            $table->integer('revision')->default(1);
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
            $table->dateTime('updated_at')->default('CURRENT_TIMESTAMP');
            $table->unique(['tenant_id', 'user_id', 'thread_id'], 'uniq_bmark_note');
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'bookmark_notes');
        $this->dropTableIfExists($pdo, 'bookmark_collection_items');
        $this->dropTableIfExists($pdo, 'bookmark_collections');
    }
};
