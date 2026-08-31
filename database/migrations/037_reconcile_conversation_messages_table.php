<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->addColumn($pdo, 'conversation_messages', 'sender_id', 'INT NULL');
        $this->addColumn($pdo, 'conversation_messages', 'message', 'TEXT NULL');
        $this->addColumn($pdo, 'conversation_messages', 'is_read', 'TINYINT NOT NULL DEFAULT 0');
        $pdo->exec('UPDATE conversation_messages SET sender_id = user_id WHERE sender_id IS NULL');
        $pdo->exec('UPDATE conversation_messages SET message = content WHERE message IS NULL');
    }

    public function down(object $pdo): void
    {
        $this->dropColumn($pdo, 'conversation_messages', 'is_read');
        $this->dropColumn($pdo, 'conversation_messages', 'message');
        $this->dropColumn($pdo, 'conversation_messages', 'sender_id');
    }
};
