<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        if (!$this->hasColumn($pdo, 'categories', 'is_popular')) {
            $this->addColumn($pdo, 'categories', 'is_popular', 'TINYINT(1) NOT NULL DEFAULT 0');
        }
    }

    public function down(object $pdo): void
    {
        if ($this->hasColumn($pdo, 'categories', 'is_popular')) {
            $this->dropColumn($pdo, 'categories', 'is_popular');
        }
    }
};
