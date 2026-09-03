<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration
{
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'daily_quests', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->text('description');
            $table->text('criteria_json');
            $table->integer('reward_points');
            $table->tinyInteger('is_active')->default(1);
            $table->dateTime('created_at');
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'daily_quests');
    }
};
