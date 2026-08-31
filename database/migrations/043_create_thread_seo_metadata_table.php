<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration
{
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'thread_seo_metadata', function (Blueprint $table) {
            $table->id();
            $table->integer('thread_id')->unique();
            $table->string('meta_title', 255)->nullable();
            $table->text('meta_description')->nullable();
            $table->string('meta_keywords', 500)->nullable();
            $table->string('canonical_url', 500)->nullable();
            $table->string('og_image', 500)->nullable();
            $table->dateTime('created_at');
            $table->dateTime('updated_at');
            $table->index(['thread_id'], 'idx_thread_seo_thread_id');
            $table->foreign('thread_id')->references('id')->on('threads')->onDelete('cascade');
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'thread_seo_metadata');
    }
};
