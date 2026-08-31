<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration
{
    public function up(object $pdo): void
    {
        $this->addColumn($pdo, 'conversation_messages', 'read_at', 'VARCHAR(19) NULL');
    }

    public function down(object $pdo): void
    {
        $this->dropColumn($pdo, 'conversation_messages', 'read_at');
    }
};
