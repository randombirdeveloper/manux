<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        if (!$this->hasTable($pdo, 'thread_ratings')) {
            $this->createTable($pdo, 'thread_ratings', function (Blueprint $table): void {
                $table->id();
                $table->string('tenant_id', 64)->default('default');
                $table->integer('thread_id');
                $table->integer('user_id');
                $table->integer('rating');
                $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
                $table->dateTime('updated_at')->default('CURRENT_TIMESTAMP');
                $table->unique(['tenant_id', 'thread_id', 'user_id'], 'uq_thread_user_rating');
                $table->index(['tenant_id', 'thread_id'], 'idx_thread_ratings_thread');
            });
        }

        if ($this->hasTable($pdo, 'threads')) {
            if (!$this->hasColumn($pdo, 'threads', 'rating_sum')) {
                $this->addColumn($pdo, 'threads', 'rating_sum', 'INTEGER NOT NULL DEFAULT 0');
            }
            if (!$this->hasColumn($pdo, 'threads', 'rating_count')) {
                $this->addColumn($pdo, 'threads', 'rating_count', 'INTEGER NOT NULL DEFAULT 0');
            }
            if (!$this->hasColumn($pdo, 'threads', 'bayesian_rating')) {
                $this->addColumn($pdo, 'threads', 'bayesian_rating', 'DECIMAL(3,2) NOT NULL DEFAULT 0.00');
            }
        }
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'thread_ratings');

        if ($this->hasTable($pdo, 'threads')) {
            $this->dropColumn($pdo, 'threads', 'bayesian_rating');
            $this->dropColumn($pdo, 'threads', 'rating_count');
            $this->dropColumn($pdo, 'threads', 'rating_sum');
        }
    }
};
