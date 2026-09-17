<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'saved_searches', function (Blueprint $table): void {
            $table->id();
            $table->string('tenant_id', 64)->default('default');
            $table->integer('user_id');
            $table->string('name', 100);
            $table->text('criteria_json');
            $table->integer('notify_in_app')->default(1);
            $table->integer('notify_email_digest')->default(0);
            $table->integer('last_scanned_id')->default(0);
            $table->string('status', 32)->default('active');
            $table->integer('revision')->default(1);
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
            $table->dateTime('updated_at')->default('CURRENT_TIMESTAMP');
            $table->index(['tenant_id', 'user_id', 'status'], 'idx_saved_searches_user');
        });

        $this->createTable($pdo, 'saved_search_matches', function (Blueprint $table): void {
            $table->id();
            $table->string('tenant_id', 64)->default('default');
            $table->integer('saved_search_id');
            $table->integer('search_revision')->default(1);
            $table->string('result_type', 32);
            $table->integer('result_id');
            $table->dateTime('notified_at')->nullable();
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
            $table->unique(['saved_search_id', 'result_type', 'result_id'], 'uniq_saved_search_match');
            $table->index(['tenant_id', 'saved_search_id'], 'idx_matches_tenant_search');
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'saved_search_matches');
        $this->dropTableIfExists($pdo, 'saved_searches');
    }
};
