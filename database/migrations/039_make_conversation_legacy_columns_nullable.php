<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);

        if ($driver === 'sqlite') {
            $pdo->exec("CREATE TABLE conversation_messages_reconciled (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                conversation_id INT NOT NULL,
                user_id INT NULL,
                content TEXT NULL,
                sender_id INT NULL,
                message TEXT NULL,
                is_read TINYINT NOT NULL DEFAULT 0,
                created_at VARCHAR(19) NOT NULL
            )");
            $pdo->exec("INSERT INTO conversation_messages_reconciled (
                id, conversation_id, user_id, content, sender_id, message, is_read, created_at
            ) SELECT
                id, conversation_id, user_id, content,
                COALESCE(sender_id, user_id), COALESCE(message, content), COALESCE(is_read, 0), created_at
            FROM conversation_messages");
            $pdo->exec("DROP TABLE conversation_messages");
            $pdo->exec("ALTER TABLE conversation_messages_reconciled RENAME TO conversation_messages");
            return;
        }

        $pdo->exec("ALTER TABLE conversation_messages MODIFY user_id INT NULL");
        $pdo->exec("ALTER TABLE conversation_messages MODIFY content TEXT NULL");
    }

    public function down(object $pdo): void
    {
        $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);

        if ($driver === 'sqlite') {
            $pdo->exec("CREATE TABLE conversation_messages_legacy (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                conversation_id INT NOT NULL,
                user_id INT NOT NULL,
                content TEXT NOT NULL,
                sender_id INT NULL,
                message TEXT NULL,
                is_read TINYINT NOT NULL DEFAULT 0,
                created_at VARCHAR(19) NOT NULL
            )");
            $pdo->exec("INSERT INTO conversation_messages_legacy (
                id, conversation_id, user_id, content, sender_id, message, is_read, created_at
            ) SELECT
                id, conversation_id, COALESCE(user_id, sender_id, 0), COALESCE(content, message, ''),
                sender_id, message, is_read, created_at
            FROM conversation_messages");
            $pdo->exec("DROP TABLE conversation_messages");
            $pdo->exec("ALTER TABLE conversation_messages_legacy RENAME TO conversation_messages");
            return;
        }

        $pdo->exec("UPDATE conversation_messages SET user_id = COALESCE(user_id, sender_id, 0)");
        $pdo->exec("UPDATE conversation_messages SET content = COALESCE(content, message, '')");
        $pdo->exec("ALTER TABLE conversation_messages MODIFY user_id INT NOT NULL");
        $pdo->exec("ALTER TABLE conversation_messages MODIFY content TEXT NOT NULL");
    }
};
