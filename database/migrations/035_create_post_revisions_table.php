<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'post_revisions', function (Blueprint $table) {
            $table->id();
            $table->integer('post_id');
            $table->integer('user_id');
            $table->text('old_content');
            $table->text('new_content');
            $table->string('edit_reason', 255)->nullable();
            $table->string('created_at', 19);
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'post_revisions');
    }
};
