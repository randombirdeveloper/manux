<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->addColumn($pdo, 'dm_messages', 'deleted', 'TINYINT NOT NULL DEFAULT 0');
        $this->addColumn($pdo, 'dm_messages', 'deleted_at', 'DATETIME NULL');
        $this->addColumn($pdo, 'dm_messages', 'deleted_by', 'INT NULL');

        $this->addColumn($pdo, 'dm_participants', 'is_typing', 'TINYINT NOT NULL DEFAULT 0');
        $this->addColumn($pdo, 'dm_participants', 'last_typing_at', 'DATETIME NULL');
        $this->addColumn($pdo, 'dm_participants', 'last_seen_message_id', 'INT NULL');

        $this->addColumn($pdo, 'roles', 'max_dm_messages', 'INT NOT NULL DEFAULT 100');
        $this->addColumn($pdo, 'roles', 'max_dm_conversations', 'INT NOT NULL DEFAULT 20');

        if ($this->hasTable($pdo, 'system_settings')) {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM system_settings WHERE key_name = ?');
            $stmt->execute(['dm_default_privacy']);
            if ((int)$stmt->fetchColumn() === 0) {
                $ins = $pdo->prepare('INSERT INTO system_settings (key_name, value_text, updated_at) VALUES (?, ?, ?)');
                $ins->execute(['dm_default_privacy', 'everyone', date('Y-m-d H:i:s')]);
            }
        }
    }

    public function down(object $pdo): void
    {
        $this->dropColumn($pdo, 'roles', 'max_dm_conversations');
        $this->dropColumn($pdo, 'roles', 'max_dm_messages');
        $this->dropColumn($pdo, 'dm_participants', 'last_seen_message_id');
        $this->dropColumn($pdo, 'dm_participants', 'last_typing_at');
        $this->dropColumn($pdo, 'dm_participants', 'is_typing');
        $this->dropColumn($pdo, 'dm_messages', 'deleted_by');
        $this->dropColumn($pdo, 'dm_messages', 'deleted_at');
        $this->dropColumn($pdo, 'dm_messages', 'deleted');

        if ($this->hasTable($pdo, 'system_settings')) {
            $del = $pdo->prepare('DELETE FROM system_settings WHERE key_name = ?');
            $del->execute(['dm_default_privacy']);
        }
    }
};
