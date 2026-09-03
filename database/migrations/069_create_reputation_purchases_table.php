<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration
{
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'reputation_purchases', function (Blueprint $table): void {
            $table->id();
            $table->integer('user_id');
            $table->integer('item_id');
            $table->integer('cost');
            $table->string('item_type', 50);
            $table->text('config_json');
            $table->dateTime('expires_at')->nullable();
            $table->dateTime('purchased_at');
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'reputation_purchases');
    }
};
