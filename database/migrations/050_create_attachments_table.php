<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration
{
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'attachments', function (Blueprint $table) {
            $table->id();
            $table->integer('thread_id')->nullable();
            $table->integer('post_id')->nullable();
            $table->integer('user_id');
            $table->string('file_name', 255);
            $table->string('file_path', 255);
            $table->integer('file_size');
            $table->string('mime_type', 100);
            $table->string('file_hash', 64);
            $table->integer('download_count')->default(0);
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'attachments');
    }
};
