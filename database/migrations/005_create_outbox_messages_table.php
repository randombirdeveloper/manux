<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'outbox_messages', function (Blueprint $table) {
            $table->id();
            $table->string('event_name', 150);
            $table->text('payload');
            $table->string('status', 50)->default('pending');
            $table->string('created_at', 19);
            $table->string('processed_at', 19)->nullable();
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'outbox_messages');
    }
};
