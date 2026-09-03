<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->addColumn($pdo, 'categories', 'is_qa_mode', 'TINYINT(1) NOT NULL DEFAULT 0');
    }

    public function down(object $pdo): void
    {
        $this->dropColumn($pdo, 'categories', 'is_qa_mode');
    }
};
