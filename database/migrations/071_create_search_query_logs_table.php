<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration
{
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'search_query_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('index_name', 80);
            $table->string('query', 255);
            $table->integer('result_count')->default(0);
            $table->dateTime('searched_at');
            $table->index(['result_count', 'searched_at'], 'idx_search_opportunities');
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'search_query_logs');
    }
};
