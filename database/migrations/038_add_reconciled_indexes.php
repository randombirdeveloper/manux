<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->addIndex($pdo, 'conversation_messages', 'idx_conv_msg_conv_created', ['conversation_id', 'created_at']);
        $this->addIndex($pdo, 'audit_logs', 'idx_audit_user_created', ['user_id', 'created_at']);
        $this->addIndex($pdo, 'reports', 'idx_reports_status_created', ['status', 'created_at']);
        $this->addIndex($pdo, 'personal_access_tokens', 'idx_pat_token_hash', ['token_hash']);
    }

    public function down(object $pdo): void
    {
        $this->dropIndex($pdo, 'personal_access_tokens', 'idx_pat_token_hash');
        $this->dropIndex($pdo, 'reports', 'idx_reports_status_created');
        $this->dropIndex($pdo, 'audit_logs', 'idx_audit_user_created');
        $this->dropIndex($pdo, 'conversation_messages', 'idx_conv_msg_conv_created');
    }
};
