<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration
{
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'user_streaks', function (Blueprint $table): void {
            $table->id();
            $table->integer('user_id')->unique();
            $table->integer('current_streak')->default(0);
            $table->integer('longest_streak')->default(0);
            $table->string('last_activity_date', 10);
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'user_streaks');
    }
};
