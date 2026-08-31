<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'poll_options', function (Blueprint $table) {
            $table->id();
            $table->integer('poll_id');
            $table->string('option_text', 255);
            $table->integer('votes_count')->default(0);
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'poll_options');
    }
};
