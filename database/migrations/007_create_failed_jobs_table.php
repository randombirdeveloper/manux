<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'failed_jobs', function (Blueprint $table) {
            $table->id();
            $table->string('queue', 100);
            $table->text('payload');
            $table->text('exception');
            $table->string('failed_at', 19);
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'failed_jobs');
    }
};
