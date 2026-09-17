<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'forum_layout_revisions', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 64)->default('default');
            $table->string('theme_name', 64)->default('default');
            $table->string('mode', 32);
            $table->integer('version')->default(1);
            $table->integer('author_id')->default(0);
            $table->string('note', 255)->nullable();
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
            $table->index(['tenant_id', 'theme_name']);
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'forum_layout_revisions');
    }
};
