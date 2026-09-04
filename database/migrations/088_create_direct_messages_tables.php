<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'dm_conversations', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 255)->default('');
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
            $table->dateTime('updated_at')->default('CURRENT_TIMESTAMP');
        });

        $this->createTable($pdo, 'dm_participants', function (Blueprint $table): void {
            $table->integer('conversation_id');
            $table->integer('user_id');
            $table->primary(['conversation_id', 'user_id']);
        });

        $this->createTable($pdo, 'dm_messages', function (Blueprint $table): void {
            $table->id();
            $table->integer('conversation_id');
            $table->integer('sender_id');
            $table->text('body');
            $table->integer('is_read')->default(0);
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'dm_messages');
        $this->dropTableIfExists($pdo, 'dm_participants');
        $this->dropTableIfExists($pdo, 'dm_conversations');
    }
};
