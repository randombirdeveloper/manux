<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration
{
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'user_quest_progress', function (Blueprint $table): void {
            $table->id();
            $table->integer('user_id');
            $table->integer('quest_id');
            $table->integer('progress')->default(0);
            $table->dateTime('completed_at')->nullable();
            $table->dateTime('rewarded_at')->nullable();
            $table->string('date', 10);
            $table->unique(['user_id', 'quest_id', 'date'], 'uq_user_quest_date');
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'user_quest_progress');
    }
};
