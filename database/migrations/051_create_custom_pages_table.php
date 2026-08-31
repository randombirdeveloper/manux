<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration
{
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'custom_pages', function (Blueprint $table) {
            $table->id();
            $table->string('title', 255);
            $table->string('slug', 150)->unique();
            $table->text('content_json')->nullable();
            $table->text('layout_data')->nullable();
            $table->string('meta_title', 255)->nullable();
            $table->text('meta_description')->nullable();
            $table->string('meta_keywords', 255)->nullable();
            $table->tinyInteger('is_published')->default(1);
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
            $table->dateTime('updated_at')->default('CURRENT_TIMESTAMP');
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'custom_pages');
    }
};
