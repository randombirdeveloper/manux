<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration
{
    public function up(object $pdo): void
    {
        if (!$this->hasColumn($pdo, 'users', 'status')) {
            $this->addColumn($pdo, 'users', 'status', "INT NOT NULL DEFAULT 1");
        }
    }

    public function down(object $pdo): void
    {
        $this->dropColumn($pdo, 'users', 'status');
    }
};
