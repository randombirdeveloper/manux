<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'anime_seasons', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 64)->default('default');
            $table->integer('year');
            $table->string('season_name', 32);
            $table->string('title', 128);
            $table->string('start_date', 32)->nullable();
            $table->string('end_date', 32)->nullable();
            $table->integer('is_current')->default(0);
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
            $table->dateTime('updated_at')->default('CURRENT_TIMESTAMP');
            $table->unique(['tenant_id', 'year', 'season_name'], 'uq_anime_seasons_tenant_year_name');
        });

        $this->createTable($pdo, 'anime_airing_schedules', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 64)->default('default');
            $table->integer('season_id');
            $table->integer('media_id')->default(0);
            $table->string('title', 191);
            $table->string('romaji_title', 191)->nullable();
            $table->string('broadcast_day', 16)->default('sunday');
            $table->string('broadcast_time', 8)->default('00:00');
            $table->integer('total_episodes')->nullable();
            $table->integer('current_episode')->default(0);
            $table->string('status', 32)->default('airing');
            $table->text('banner_url')->nullable();
            $table->text('synopsis')->nullable();
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
            $table->dateTime('updated_at')->default('CURRENT_TIMESTAMP');
            $table->index(['tenant_id', 'season_id', 'broadcast_day'], 'idx_anime_schedules_day');
        });

        $this->createTable($pdo, 'user_anime_watchlist', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 64)->default('default');
            $table->integer('user_id');
            $table->integer('schedule_id');
            $table->string('watch_status', 32)->default('watching');
            $table->integer('score')->nullable();
            $table->integer('progress_episode')->default(0);
            $table->text('notes')->nullable();
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
            $table->dateTime('updated_at')->default('CURRENT_TIMESTAMP');
            $table->unique(['tenant_id', 'user_id', 'schedule_id'], 'uq_user_watchlist_entry');
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'user_anime_watchlist');
        $this->dropTableIfExists($pdo, 'anime_airing_schedules');
        $this->dropTableIfExists($pdo, 'anime_seasons');
    }
};
