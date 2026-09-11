<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        if ($this->hasTable($pdo, 'dm_conversations') && !$this->hasColumn($pdo, 'dm_conversations', 'tenant_id')) {
            $this->addColumn($pdo, 'dm_conversations', 'tenant_id', 'INT NULL DEFAULT 0');
        }
    }

    public function down(object $pdo): void
    {
        if ($this->hasTable($pdo, 'dm_conversations') && $this->hasColumn($pdo, 'dm_conversations', 'tenant_id')) {
            $this->dropColumn($pdo, 'dm_conversations', 'tenant_id');
        }
    }
};
