<?php

declare(strict_types=1);

use App\Database\Migration;

return new class () extends Migration {
    public function up(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'conversation_messages_legacy');
        $this->dropTableIfExists($pdo, 'conversation_messages_reconciled');
        $this->dropTableIfExists($pdo, 'feed_session_items_legacy');
        $this->dropTableIfExists($pdo, 'personal_access_tokens_legacy');
    }

    public function down(object $pdo): void
    {
    }
};
