<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration
{
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'reputation_shop_items', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->string('type', 50);
            $table->integer('cost');
            $table->text('config_json');
            $table->tinyInteger('is_active')->default(1);
            $table->dateTime('created_at');
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'reputation_shop_items');
    }
};
