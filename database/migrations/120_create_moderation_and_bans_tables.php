<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'category_moderators', function (Blueprint $table): void {
            $table->id();
            $table->string('tenant_id', 64)->default('default');
            $table->integer('user_id');
            $table->integer('category_id');
            $table->tinyInteger('include_descendants')->default(0);
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
            $table->index(['user_id', 'category_id']);
            $table->index(['category_id']);
            $table->index(['tenant_id', 'user_id']);
        });

        $this->createTable($pdo, 'user_bans', function (Blueprint $table): void {
            $table->id();
            $table->string('tenant_id', 64)->default('default');
            $table->integer('user_id');
            $table->integer('banned_by');
            $table->string('scope', 32)->default('site');
            $table->integer('category_id')->nullable();
            $table->text('reason');
            $table->dateTime('expires_at')->nullable();
            $table->dateTime('revoked_at')->nullable();
            $table->integer('revoked_by')->nullable();
            $table->text('revocation_reason')->nullable();
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
            $table->index(['user_id', 'scope']);
            $table->index(['category_id']);
            $table->index(['expires_at']);
            $table->index(['tenant_id', 'user_id']);
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'user_bans');
        $this->dropTableIfExists($pdo, 'category_moderators');
    }
};
