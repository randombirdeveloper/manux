<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration
{
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'thread_drafts', function (Blueprint $table) {
            $table->id();
            $table->integer('user_id');
            $table->integer('category_id')->nullable();
            $table->string('title', 255)->nullable();
            $table->text('content');
            $table->string('draft_type', 20)->default('thread');
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
            $table->dateTime('updated_at')->default('CURRENT_TIMESTAMP');
            $table->unique(['user_id', 'draft_type', 'category_id']);
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'thread_drafts');
    }
};
