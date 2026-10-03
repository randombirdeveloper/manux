<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $driver = $this->driver($pdo);

        if ($driver === 'sqlite') {
            $this->createTable($pdo, 'conversation_messages_reconciled', function (Blueprint $table) {
                $table->id();
                $table->integer('conversation_id');
                $table->integer('user_id')->nullable();
                $table->text('content')->nullable();
                $table->integer('sender_id')->nullable();
                $table->text('message')->nullable();
                $table->tinyInteger('is_read')->default(0);
                $table->string('created_at', 19);
            });
            $pdo->exec("INSERT INTO conversation_messages_reconciled (
                id, conversation_id, user_id, content, sender_id, message, is_read, created_at
            ) SELECT
                id, conversation_id, user_id, content,
                COALESCE(sender_id, user_id), COALESCE(message, content), COALESCE(is_read, 0), created_at
            FROM conversation_messages");
            $this->dropTable($pdo, 'conversation_messages');
            $pdo->exec("ALTER TABLE conversation_messages_reconciled RENAME TO conversation_messages");
            return;
        }

        $pdo->exec("ALTER TABLE conversation_messages MODIFY user_id INT NULL");
        $pdo->exec("ALTER TABLE conversation_messages MODIFY content TEXT NULL");
    }

    public function down(object $pdo): void
    {
        $driver = $this->driver($pdo);

        if ($driver === 'sqlite') {
            $this->createTable($pdo, 'conversation_messages_legacy', function (Blueprint $table) {
                $table->id();
                $table->integer('conversation_id');
                $table->integer('user_id');
                $table->text('content');
                $table->integer('sender_id')->nullable();
                $table->text('message')->nullable();
                $table->tinyInteger('is_read')->default(0);
                $table->string('created_at', 19);
            });
            $pdo->exec("INSERT INTO conversation_messages_legacy (
                id, conversation_id, user_id, content, sender_id, message, is_read, created_at
            ) SELECT
                id, conversation_id, COALESCE(user_id, sender_id, 0), COALESCE(content, message, ''),
                sender_id, message, is_read, created_at
            FROM conversation_messages");
            $this->dropTable($pdo, 'conversation_messages');
            $pdo->exec("ALTER TABLE conversation_messages_legacy RENAME TO conversation_messages");
            return;
        }

        $pdo->exec("UPDATE conversation_messages SET user_id = COALESCE(user_id, sender_id, 0)");
        $pdo->exec("UPDATE conversation_messages SET content = COALESCE(content, message, '')");
        $pdo->exec("ALTER TABLE conversation_messages MODIFY user_id INT NOT NULL");
        $pdo->exec("ALTER TABLE conversation_messages MODIFY content TEXT NOT NULL");
    }
};
