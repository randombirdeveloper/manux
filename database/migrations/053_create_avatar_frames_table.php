<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration
{
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'avatar_frames', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('asset_path', 255);
            $table->string('css_class', 100)->nullable();
            $table->integer('min_reputation')->default(0);
            $table->integer('role_id')->nullable();
            $table->tinyInteger('is_active')->default(1);
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
        });

        try {
            $pdo->exec("ALTER TABLE `users` ADD COLUMN `banner_url` VARCHAR(255) NULL");
        } catch (\Throwable $e) {
        }

        try {
            $pdo->exec("ALTER TABLE `users` ADD COLUMN `avatar_frame_id` INT NULL");
        } catch (\Throwable $e) {
        }
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'avatar_frames');
    }
};
