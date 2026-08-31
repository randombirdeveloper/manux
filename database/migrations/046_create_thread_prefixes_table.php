<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration
{
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'thread_prefixes', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 120)->default('');
            $table->string('icon', 100)->nullable();
            $table->string('bg_color', 50)->default('#6366F1');
            $table->string('text_color', 50)->default('#FFFFFF');
            $table->string('css_class', 100)->nullable();
            $table->tinyInteger('is_active')->default(1);
            $table->tinyInteger('auto_lock')->default(0);
            $table->tinyInteger('auto_pin')->default(0);
            $table->integer('order_num')->default(0);
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
            $table->dateTime('updated_at')->default('CURRENT_TIMESTAMP');
        });

        $this->createTable($pdo, 'thread_prefix_categories', function (Blueprint $table) {
            $table->integer('prefix_id');
            $table->integer('category_id');
            $table->primary(['prefix_id', 'category_id']);
        });

        $this->createTable($pdo, 'thread_prefix_roles', function (Blueprint $table) {
            $table->integer('prefix_id');
            $table->integer('role_id');
            $table->primary(['prefix_id', 'role_id']);
        });

        try {
            $pdo->exec("ALTER TABLE `threads` ADD COLUMN `prefix_id` INT NULL");
        } catch (\Throwable $e) {
        }
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'thread_prefix_roles');
        $this->dropTableIfExists($pdo, 'thread_prefix_categories');
        $this->dropTableIfExists($pdo, 'thread_prefixes');
    }
};
