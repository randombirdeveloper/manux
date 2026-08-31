<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'webhooks', function (Blueprint $table) {
            $table->id();
            $table->string('event', 100);
            $table->text('target_url');
            $table->string('secret', 100);
            $table->string('status', 20)->default('active');
            $table->string('created_at', 19);
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'webhooks');
    }
};
