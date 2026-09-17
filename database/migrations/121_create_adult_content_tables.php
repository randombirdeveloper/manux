<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'thread_adult_contents', function (Blueprint $table): void {
            $table->integer('thread_id')->primary();
            $table->string('tenant_id', 64)->default('default');
            $table->tinyInteger('is_adult')->default(1);
            $table->integer('marked_by')->nullable();
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
            $table->dateTime('updated_at')->default('CURRENT_TIMESTAMP');
            $table->index(['tenant_id', 'is_adult']);
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'thread_adult_contents');
    }
};
