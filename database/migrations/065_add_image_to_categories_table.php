<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->addColumn($pdo, 'categories', 'image', 'VARCHAR(255) NULL');
    }

    public function down(object $pdo): void
    {
        $this->dropColumn($pdo, 'categories', 'image');
    }
};
