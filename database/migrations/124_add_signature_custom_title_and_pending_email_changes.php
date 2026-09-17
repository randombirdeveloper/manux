<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->addColumn($pdo, 'users', 'custom_title', 'VARCHAR(100) NULL');
        $this->addColumn($pdo, 'users', 'signature', 'TEXT NULL');

        $this->createTable($pdo, 'pending_email_changes', function (Blueprint $table): void {
            $table->id();
            $table->integer('user_id');
            $table->string('new_email', 255);
            $table->string('token_hash', 64);
            $table->dateTime('expires_at');
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
            $table->dateTime('used_at')->nullable();
            $table->index(['user_id']);
            $table->index(['token_hash']);
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'pending_email_changes');
        $this->dropColumn($pdo, 'users', 'signature');
        $this->dropColumn($pdo, 'users', 'custom_title');
    }
};
