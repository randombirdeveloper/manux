<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration
{
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'mal_user_profiles', function (Blueprint $table) {
            $table->id();
            $table->integer('user_id')->unique();
            $table->string('mal_username', 100);
            $table->integer('anime_count')->default(0);
            $table->integer('manga_count')->default(0);
            $table->double('mean_score')->default(0.0);
            $table->double('days_watched')->default(0.0);
            $table->text('stats_json')->nullable();
            $table->text('favorites_json')->nullable();
            $table->dateTime('last_synced_at')->nullable();
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'mal_user_profiles');
    }
};
