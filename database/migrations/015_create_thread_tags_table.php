<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'thread_tags', function (Blueprint $table) {
            $table->integer('thread_id');
            $table->integer('tag_id');
            $table->primary(['thread_id', 'tag_id']);
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'thread_tags');
    }
};
