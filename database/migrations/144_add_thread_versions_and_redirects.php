<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        if ($this->hasTable($pdo, 'threads') && !$this->hasColumn($pdo, 'threads', 'version')) {
            $this->addColumn($pdo, 'threads', 'version', 'INTEGER NOT NULL DEFAULT 1');
        }

        if (!$this->hasTable($pdo, 'thread_redirects')) {
            $this->createTable($pdo, 'thread_redirects', function (Blueprint $table): void {
                $table->id();
                $table->string('tenant_id', 64)->default('default');
                $table->integer('source_thread_id');
                $table->integer('target_thread_id');
                $table->string('reason', 32)->default('merge');
                $table->integer('created_by')->nullable();
                $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
                $table->unique(['tenant_id', 'source_thread_id'], 'uniq_thread_redirect_source');
                $table->index(['target_thread_id']);
            });
        }
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'thread_redirects');
    }
};
