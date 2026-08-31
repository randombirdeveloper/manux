<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'notification_preferences', function (Blueprint $table) {
            $table->id();
            $table->integer('user_id');
            $table->tinyInteger('email_notifications')->default(1);
            $table->tinyInteger('database_notifications')->default(1);
            $table->tinyInteger('broadcast_notifications')->default(1);
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'notification_preferences');
    }
};
