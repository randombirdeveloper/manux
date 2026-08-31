<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'thread_subscriptions', function (Blueprint $table) {
            $table->integer('user_id');
            $table->integer('thread_id');
            $table->string('created_at', 19);
            $table->primary(['user_id', 'thread_id']);
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'thread_subscriptions');
    }
};
