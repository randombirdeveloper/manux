<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'layout_revisions', function (Blueprint $table) {
            $table->id();
            $table->integer('layout_id');
            $table->integer('version');
            $table->text('data_json');
            $table->integer('author_id')->default(0);
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
            $table->foreign('layout_id')->references('id')->on('page_layouts')->onDelete('cascade');
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'layout_revisions');
    }
};
